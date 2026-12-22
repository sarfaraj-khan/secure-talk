<?php
// admin.php - Secure Talk Admin Panel (Liquid Glass UI + FA Icons + Export + Backup + Firewall + Radar XSS Fix)

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

require 'db.php';
session_name('ST_ADMIN');
session_start();
// CSRF guard: dusri website se POST nahi chalega
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_ORIGIN'])) {
    $origin_host = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    if ($origin_host && $origin_host !== $_SERVER['HTTP_HOST']) { http_response_code(403); exit('Forbidden'); }
}


// --- PUSHER CONFIG ---
define('PUSHER_APP_ID', 'YOUR_VALUE_HERE');
define('PUSHER_KEY', 'YOUR_VALUE_HERE');
define('PUSHER_SECRET', 'YOUR_VALUE_HERE');
define('PUSHER_CLUSTER', 'ap2');

function trigger_pusher($channel, $event, $data) {
    if (!function_exists('curl_init')) { return; } 
    $path = "/apps/" . PUSHER_APP_ID . "/events";
    $auth_timestamp = time();
    $auth_version = '1.0';
    $body = json_encode(['name' => $event, 'channel' => $channel, 'data' => json_encode($data)]);
    $body_md5 = md5($body);
    $params = "auth_key=" . PUSHER_KEY . "&auth_timestamp=" . $auth_timestamp . "&auth_version=" . $auth_version . "&body_md5=" . $body_md5;
    $signature = hash_hmac('sha256', "POST\n$path\n$params", PUSHER_SECRET);
    $url = "https://api-" . PUSHER_CLUSTER . ".pusher.com" . $path . "?" . $params . "&auth_signature=" . $signature;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($ch);
    curl_close($ch);
}





// ==========================================
// --- SIRI SHORTCUT WEBHOOK FOR PRIVACY (SMART TOGGLE) ---
// ==========================================
if (isset($_GET['webhook_privacy']) && isset($_GET['key'])) {
    $secret_key = "YOUR_PRIVACY_SECRET_KEY"; 
    
    if ($_GET['key'] === $secret_key) {
        $flag_file = 'privacy_mode.flag';
        
        if (isset($_GET['status'])) {
            $status = ($_GET['status'] === 'off') ? 'off' : 'on';
        } else {
            // Smart Toggle: Agar file hai toh off kar do, nahi hai toh on kar do
            $status = file_exists($flag_file) ? 'off' : 'on';
        }
        
        if ($status === 'on') {
            file_put_contents($flag_file, 'active');
        } else {
            if (file_exists($flag_file)) unlink($flag_file);
        }
        
        trigger_pusher('chat_channel', 'privacy_trigger', ['status' => $status]);
        echo json_encode(['status' => 'success', 'mode' => $status]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized key']);
    }
    exit;
}
// ==========================================





// --- CONFIG ---
$ADMIN_PASS = 'YOUR_VALUE_HERE'; 
$DELETE_PASS = 'YOUR_VALUE_HERE';      

// ==========================================
// --- SECRET URL WIPE (NO LOGIN REQUIRED) ---
// ==========================================
if (isset($_GET['secret_wipe']) && $_GET['secret_wipe'] === 'YOUR_SECRET_WIPE_KEY') { // Siri Shortcut delete: apna secret key yahan set karo, kisi ko share mat karo
    $cloud_name = 'YOUR_VALUE_HERE'; 
    $api_key = 'YOUR_VALUE_HERE'; 
    $api_secret = 'YOUR_VALUE_HERE'; 
    
    $vid_res = $conn->query("SELECT media_path FROM messages WHERE media_path LIKE '%cloudinary.com%'");
    if ($vid_res && $vid_res->num_rows > 0) {
        while ($row = $vid_res->fetch_assoc()) {
            $path = $row['media_path']; 
            $url_path = parse_url($path, PHP_URL_PATH);
            $resource_type = (strpos($url_path, '/image/upload/') !== false) ? 'image' : ((strpos($url_path, '/raw/upload/') !== false) ? 'raw' : 'video');
            $after_upload = preg_replace('#^.*/(?:image|video|raw)/upload/(?:v[0-9]+/)?#', '', $url_path);
            $public_id = ($resource_type === 'raw') ? ltrim(urldecode($after_upload), '/') : preg_replace('/\.[^.]+$/', '', ltrim(urldecode($after_upload), '/'));
            
            $timestamp = time(); 
            $signature = sha1("public_id=" . $public_id . "&timestamp=" . $timestamp . $api_secret);
            
            $ch = curl_init("https://api.cloudinary.com/v1_1/" . $cloud_name . "/" . $resource_type . "/destroy");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, [
                'public_id' => $public_id, 
                'api_key' => $api_key, 
                'timestamp' => $timestamp, 
                'signature' => $signature
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
            curl_exec($ch); 
            curl_close($ch);
        }
    }
    
    $files = glob('uploads/*'); 
    foreach($files as $file) { 
        if(is_file($file) && basename($file) != 'bg_live.jpg') { 
            unlink($file); 
        } 
    }
    
    if (file_exists('loc.txt')) { unlink('loc.txt'); }
    if (file_exists('push_limit.txt')) { unlink('push_limit.txt'); }
    
    $conn->query("TRUNCATE TABLE messages"); 
    $conn->query("TRUNCATE TABLE active_calls"); 
    $conn->query("TRUNCATE TABLE reactions");
    $conn->query("TRUNCATE TABLE activity_logs");
    
    trigger_pusher('chat_channel', 'clear_event', ['message' => 'ALL_CLEARED']);
    echo json_encode(['status' => 'success', 'message' => 'Wiped via Secret URL!']);
    exit;
}

// --- EXPORT USERS ---
if (isset($_POST['export_users'])) {
    header('Content-Type: text/csv; charset=utf-8'); 
    header('Content-Disposition: attachment; filename="SecureTalk_Users.csv"');
    
    $output = fopen('php://output', 'w'); 
    fputcsv($output, array('ID', 'Username', 'Last Activity', 'Is Admin'));
    
    $res = $conn->query("SELECT id, username, last_activity, is_admin FROM users ORDER BY id DESC");
    while ($row = $res->fetch_assoc()) { 
        fputcsv($output, $row); 
    } 
    fclose($output); 
    exit;
}

// --- DATABASE FULL BACKUP (.sql) ---
if (isset($_POST['backup_db'])) {
    $tables = array(); 
    $result = $conn->query("SHOW TABLES");
    while($row = $result->fetch_row()) { 
        $tables[] = $row[0]; 
    }
    
    $sqlScript = "";
    foreach($tables as $table) {
        $result = $conn->query("SHOW CREATE TABLE $table"); 
        $row2 = $result->fetch_row();
        $sqlScript .= "\n\n" . $row2[1] . ";\n\n";
        
        $result = $conn->query("SELECT * FROM $table"); 
        $columnCount = $result->field_count;
        
        for ($i = 0; $i < $columnCount; $i ++) {
            while($row = $result->fetch_row()) {
                $sqlScript .= "INSERT INTO $table VALUES(";
                for($j=0; $j<$columnCount; $j++) {
                    $row[$j] = $row[$j] ? addslashes($row[$j]) : NULL;
                    $row[$j] = $row[$j] ? preg_replace("/\n/","\\n",$row[$j]) : NULL;
                    if (isset($row[$j])) { 
                        $sqlScript .= '"' . $row[$j] . '"'; 
                    } else { 
                        $sqlScript .= '""'; 
                    }
                    if ($j < ($columnCount - 1)) { 
                        $sqlScript .= ','; 
                    }
                }
                $sqlScript .= ");\n";
            }
        }
        $sqlScript .= "\n"; 
    }
    if(!empty($sqlScript)) {
        header('Content-Type: application/x-sql'); 
        header('Content-Disposition: attachment; filename=SecureTalk_Backup_' . date('Y-m-d_H-i-s') . '.sql');
        echo $sqlScript; 
        exit;
    }
}

// Logout
if (isset($_GET['logout'])) { 
    session_destroy(); 
    header("Location: admin.php"); 
    exit; 
}

// Login Logic
$login_error = "";
if (isset($_POST['login'])) { 
    if ($_POST['pass'] === $ADMIN_PASS) { 
        $_SESSION['adm'] = true; 
        header("Location: admin.php"); 
        exit; 
    } else { 
        $login_error = "<i class='fa fa-times-circle'></i> Invalid Admin Password"; 
    }
}

// --- LOGIN PAGE DISPLAY ---
if (!isset($_SESSION['adm'])) {
    $bg_query = $conn->query("SELECT bg_image FROM settings WHERE id = 1");
    $bg = ($bg_query && $bg_query->num_rows > 0) ? $bg_query->fetch_assoc()['bg_image'] : 'uploads/bg_live.jpg';
    if(empty($bg)) $bg = 'uploads/bg_live.jpg'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Access</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body { margin: 0; height: 100vh; display: flex; justify-content: center; align-items: center; background: url('<?php echo $bg; ?>') no-repeat center center fixed; background-size: cover; font-family: 'Poppins', sans-serif; overflow: hidden; color: white; }
        body::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(5px); z-index: 0; }
        .glass-panel { position: relative; z-index: 10; width: 90%; max-width: 380px; padding: 40px 30px; text-align: center; background: rgba(20, 20, 20, 0.65); backdrop-filter: blur(25px) saturate(180%); -webkit-backdrop-filter: blur(25px) saturate(180%); border-radius: 30px; border: 1px solid rgba(255, 255, 255, 0.12); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8); }
        h2 { margin-top: 0; margin-bottom: 30px; font-weight: 600; font-size: 28px; letter-spacing: 1px; color: #fff; text-shadow: 0 0 10px rgba(0, 198, 255, 0.6), 0 0 20px rgba(0, 122, 255, 0.4); }
        .brand-red { color: #ff4757; text-shadow: 0 0 10px rgba(255, 71, 87, 0.6); }
        .input-group { margin-bottom: 18px; position: relative; }
        input { width: 100%; padding: 16px 20px; border-radius: 16px; background: rgba(0, 0, 0, 0.4); border: 1px solid rgba(255, 255, 255, 0.1); color: #fff; font-size: 15px; outline: none; transition: 0.3s ease; }
        input::placeholder { color: rgba(255,255,255,0.4); }
        input:focus { background: rgba(0, 0, 0, 0.6); border-color: #ff4757; box-shadow: 0 0 15px rgba(255, 71, 87, 0.2); }
        button { width: 100%; padding: 16px; margin-top: 15px; border: none; border-radius: 16px; background: linear-gradient(135deg, #ff4757 0%, #ff6b81 100%); color: #fff; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 10px 20px rgba(255, 71, 87, 0.3); text-transform: uppercase; letter-spacing: 1px; }
        button:hover { transform: translateY(-2px); box-shadow: 0 15px 30px rgba(255, 71, 87, 0.5); }
        .error { background: rgba(255, 59, 48, 0.2); border: 1px solid rgba(255, 59, 48, 0.5); color: #FF453A; padding: 12px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; }
        .footer-text { margin-top: 30px; color: rgba(255,255,255,0.3); font-size: 11px; }
    </style>
</head>
<body>
    <div class="glass-panel">
        <h2>Admin<span class="brand-red">Panel</span></h2>
        <?php if($login_error): ?><div class="error"><?php echo $login_error; ?></div><?php endif; ?>
        <form method="POST">
            <div class="input-group"><input type="text" placeholder="Username (Admin)" disabled style="cursor:not-allowed; opacity:0.7;"></div>
            <div class="input-group"><input type="password" name="pass" placeholder="Enter Password" required></div>
            <button type="submit" name="login"><i class="fa fa-lock"></i> Access Control</button>
        </form>
        <div class="footer-text"><i class="fa fa-shield-alt"></i> Secure Server Access Only</div>
    </div>
<script>console.log("%c🕵️‍♂️ System Info: The secure-talk application was securely developed by Sarfaraj Khan. https://sarfaraj-portfolio.page.gd/", "color:#00a884;font-size:14px;font-weight:bold;");</script>
</body>
</html>
<?php 
    exit; 
}

// ==========================================
// --- ADMIN PANEL CONTENT STARTS HERE ---
// ==========================================

// --- MAINTENANCE MODE ---
$maint_file = 'site_down.flag'; 
if (isset($_POST['toggle_maint'])) {
    if (file_exists($maint_file)) { 
        unlink($maint_file); 
        $msg = "<i class='fa fa-check-circle'></i> Site is now LIVE!"; 
    } else { 
        file_put_contents($maint_file, "On"); 
        $msg = "<i class='fa fa-exclamation-triangle'></i> Maintenance Mode Activated!"; 
    }
}
$is_maint_active = file_exists($maint_file);

// --- FIREWALL BAN LOGIC ---
$ban_file = 'banned_ips.json';
$banned_ips = file_exists($ban_file) ? json_decode(file_get_contents($ban_file), true) : [];
if(!is_array($banned_ips)) $banned_ips = [];

if (isset($_POST['ban_ip'])) {
    $ip_to_ban = trim($_POST['ip_to_ban']);
    if (!empty($ip_to_ban)) {
        if (!in_array($ip_to_ban, $banned_ips)) {
            $banned_ips[] = $ip_to_ban;
            file_put_contents($ban_file, json_encode($banned_ips));
            $msg = "<i class='fa fa-ban'></i> IP $ip_to_ban Banned successfully!";
        } else { 
            $msg = "<i class='fa fa-exclamation-circle'></i> IP is already banned."; 
        }
    }
}

if (isset($_POST['unban_ip'])) {
    $ip_to_unban = trim($_POST['ip_to_unban']);
    if (($key = array_search($ip_to_unban, $banned_ips)) !== false) {
        unset($banned_ips[$key]); 
        $banned_ips = array_values($banned_ips);
        file_put_contents($ban_file, json_encode($banned_ips));
        $msg = "<i class='fa fa-check-circle'></i> IP $ip_to_unban Unbanned.";
    }
}

// --- WALLPAPER UPLOAD ---
if (isset($_FILES['bg'])) {
    $temp_file = $_FILES['bg']['tmp_name']; 
    $target = "uploads/bg_live.jpg";
    $ext = strtolower(pathinfo($_FILES['bg']['name'], PATHINFO_EXTENSION));
    
    if (!is_dir('uploads')) { 
        mkdir('uploads', 0777, true); 
    }
    
    if ($ext == 'heic') { 
        $msg = "<i class='fa fa-times-circle'></i> iPhone HEIC format not supported."; 
    } else {
        $info = getimagesize($temp_file); 
        $image = null;
        if ($info['mime'] == 'image/jpeg') { 
            $image = imagecreatefromjpeg($temp_file); 
        } elseif ($info['mime'] == 'image/png') { 
            $image = imagecreatefrompng($temp_file); 
        }
        if ($image) {
            imagejpeg($image, $target, 60); 
            imagedestroy($image);
            $conn->query("UPDATE settings SET bg_image = '$target' WHERE id = 1");
            $msg = "<i class='fa fa-image'></i> Wallpaper Updated!";
        } else { 
            $msg = "<i class='fa fa-times-circle'></i> Error: Invalid Image."; 
        }
    }
}




// ==========================================
if (isset($_POST['toggle_privacy'])) {
    $privacy_status = $_POST['privacy_status'];
    if($privacy_status === 'on') {
        file_put_contents('privacy_mode.flag', 'active');
    } else {
        if(file_exists('privacy_mode.flag')) unlink('privacy_mode.flag');
    }
    trigger_pusher('chat_channel', 'privacy_trigger', ['status' => $privacy_status]);
    $msg = "<i class='fa fa-user-shield'></i> Privacy Curtain Status: " . strtoupper($privacy_status);
}
// ==========================================







if (isset($_POST['delete_user_messages']) && ($_POST['confirm_delete'] ?? '') !== 'DELETE') {
    $msg = "<i class='fa fa-shield'></i> Pehle DELETE type karo.";
} elseif (isset($_POST['delete_user_messages'])) {
    $target_user = $conn->real_escape_string($_POST['username_messages_delete']);
    // Cloudinary media bhi delete karo
    $cloud_deleted = 0; $cloud_total = 0;
    $vid_res = $conn->query("SELECT media_path FROM messages WHERE username = '$target_user' AND media_path LIKE '%cloudinary.com%'");
    if ($vid_res && $vid_res->num_rows > 0) { $cloud_total = $vid_res->num_rows;
$cloud_name = 'YOUR_VALUE_HERE'; 
    $api_key = 'YOUR_VALUE_HERE'; 
    $api_secret = 'YOUR_VALUE_HERE'; 
        while ($row = $vid_res->fetch_assoc()) {
            $path = $row['media_path'];
            $url_path = parse_url($path, PHP_URL_PATH);
            $resource_type = (strpos($url_path, '/image/upload/') !== false) ? 'image' : ((strpos($url_path, '/raw/upload/') !== false) ? 'raw' : 'video');
            $after_upload = preg_replace('#^.*/(?:image|video|raw)/upload/(?:v[0-9]+/)?#', '', $url_path);
            $public_id = ($resource_type === 'raw') ? ltrim(urldecode($after_upload), '/') : preg_replace('/\.[^.]+$/', '', ltrim(urldecode($after_upload), '/'));
            $timestamp = time();
            $signature = sha1("public_id=" . $public_id . "&timestamp=" . $timestamp . $api_secret);
            $ch = curl_init("https://api.cloudinary.com/v1_1/" . $cloud_name . "/" . $resource_type . "/destroy");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, ['public_id' => $public_id, 'api_key' => $api_key, 'timestamp' => $timestamp, 'signature' => $signature]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $resp = json_decode(curl_exec($ch), true); if (($resp['result'] ?? '') === 'ok') $cloud_deleted++;
            curl_close($ch);
        }
    }
    $del = $conn->query("DELETE FROM messages WHERE username = '$target_user'");
    $count = $conn->affected_rows;
    $msg = "<i class='fa fa-trash'></i> '$target_user' ke $count messages delete ho gaye. Cloudinary: $cloud_deleted/$cloud_total";
}

// --- CLEAR ALL CHATS ---
if (isset($_POST['clear_chat']) && ($_POST['confirm_delete'] ?? '') !== 'DELETE') {
    $msg = "<i class='fa fa-shield'></i> Danger Zone Guard: pehle DELETE type karo, tabhi clear hoga.";
} elseif (isset($_POST['clear_chat'])) {
    $cloud_name = 'YOUR_VALUE_HERE'; 
    $api_key = 'YOUR_VALUE_HERE'; 
    $api_secret = 'YOUR_VALUE_HERE'; 
    
    $cloud_deleted = 0; $cloud_total = 0;
    $vid_res = $conn->query("SELECT media_path FROM messages WHERE media_path LIKE '%cloudinary.com%'");
    if ($vid_res && $vid_res->num_rows > 0) { $cloud_total = $vid_res->num_rows;
        while ($row = $vid_res->fetch_assoc()) {
            $path = $row['media_path']; 
            $url_path = parse_url($path, PHP_URL_PATH);
            $resource_type = (strpos($url_path, '/image/upload/') !== false) ? 'image' : ((strpos($url_path, '/raw/upload/') !== false) ? 'raw' : 'video');
            $after_upload = preg_replace('#^.*/(?:image|video|raw)/upload/(?:v[0-9]+/)?#', '', $url_path);
            $public_id = ($resource_type === 'raw') ? ltrim(urldecode($after_upload), '/') : preg_replace('/\.[^.]+$/', '', ltrim(urldecode($after_upload), '/'));
            $timestamp = time(); 
            $signature = sha1("public_id=" . $public_id . "&timestamp=" . $timestamp . $api_secret);
            
            $ch = curl_init("https://api.cloudinary.com/v1_1/" . $cloud_name . "/" . $resource_type . "/destroy");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, ['public_id' => $public_id, 'api_key' => $api_key, 'timestamp' => $timestamp, 'signature' => $signature]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
            $resp = json_decode(curl_exec($ch), true); if (($resp['result'] ?? '') === 'ok') $cloud_deleted++;
            curl_close($ch);
        }
    }
    
    $files = glob('uploads/*'); 
    foreach($files as $file) { 
        if(is_file($file)) { 
            if(basename($file) == 'bg_live.jpg') continue; 
            unlink($file); 
        } 
    }
    
    if (file_exists('loc.txt')) { unlink('loc.txt'); } 
    if (file_exists('push_limit.txt')) { unlink('push_limit.txt'); }
    
    $conn->query("TRUNCATE TABLE messages"); 
    $conn->query("TRUNCATE TABLE active_calls"); 
    $conn->query("TRUNCATE TABLE reactions");
    $conn->query("TRUNCATE TABLE activity_logs");
    
    trigger_pusher('chat_channel', 'clear_event', ['message' => 'ALL_CLEARED']);
    $msg = "<i class='fa fa-fire'></i> All Data & Chats Wiped! Cloudinary files deleted: $cloud_deleted / $cloud_total";
}

// --- USER MANAGEMENT ---
if (isset($_POST['only_delete_user']) && ($_POST['confirm_delete'] ?? '') !== 'DELETE') { $msg = "<i class='fa fa-shield'></i> Pehle DELETE type karo."; }
elseif (isset($_POST['only_delete_user'])) {
    $target_user = $conn->real_escape_string($_POST['username_to_delete']);
    $conn->query("DELETE FROM users WHERE username = '$target_user' AND username != 'admin'");
    $conn->query("DELETE FROM active_sessions WHERE username = '$target_user'");
    $conn->query("DELETE FROM active_calls WHERE caller_name = '$target_user' OR target_user = '$target_user'");
    $conn->query("INSERT INTO activity_logs (username, action) VALUES ('$target_user', 'Offline')");
    $msg = "<i class='fa fa-user-times'></i> User '$target_user' removed (ghost session cleaned).";
}

if (isset($_POST['wipe_user_data']) && ($_POST['confirm_delete'] ?? '') !== 'DELETE') {
    $msg = "<i class='fa fa-shield'></i> Danger Zone Guard: pehle DELETE type karo, tabhi wipe hoga.";
} elseif (isset($_POST['wipe_user_data'])) {
    if ($_POST['del_pass'] === $DELETE_PASS) {
        $target_user = $conn->real_escape_string($_POST['username_to_wipe']);
        $conn->query("DELETE FROM messages WHERE username = '$target_user'");
        $conn->query("DELETE FROM users WHERE username = '$target_user' AND username != 'admin'");
        $conn->query("DELETE FROM active_sessions WHERE username = '$target_user'");
        $conn->query("DELETE FROM active_calls WHERE caller_name = '$target_user' OR target_user = '$target_user'");
        $conn->query("INSERT INTO activity_logs (username, action) VALUES ('$target_user', 'Offline')");
        $msg = "<i class='fa fa-dumpster-fire'></i> Full Wipe Success for '$target_user'!";
    } else { 
        $msg = "<i class='fa fa-times-circle'></i> Error: Invalid Delete Password!"; 
    }
}

if (isset($_POST['add_u'])) {
    $u = trim($_POST['username']); 
    $p = $_POST['password']; 
    if(!empty($u) && !empty($p)){
        $hashed_password = password_hash($p, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param("ss", $u, $hashed_password);
            if($stmt->execute()) { 
                $msg = "<i class='fa fa-user-plus'></i> User '$u' added!"; 
            } else { 
                $msg = "<i class='fa fa-times-circle'></i> Error: Username exists."; 
            }
            $stmt->close();
        } else { 
            $msg = "<i class='fa fa-times-circle'></i> DB Error"; 
        }
    } else { 
        $msg = "<i class='fa fa-times-circle'></i> Empty Fields"; 
    }
}

if (isset($_POST['change_pass'])) {
    $target_user = trim($_POST['username_to_change']); 
    $new_pass = $_POST['new_password'];
    if (!empty($target_user) && !empty($new_pass)) {
        $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        if ($stmt) {
            $stmt->bind_param("ss", $hashed_password, $target_user); 
            $stmt->execute();
            if ($stmt->affected_rows > 0) { 
                $msg = "<i class='fa fa-key'></i> Password updated for user '$target_user'!"; 
            } else { 
                $msg = "<i class='fa fa-times-circle'></i> Error: User not found."; 
            }
            $stmt->close();
        } else { 
            $msg = "<i class='fa fa-times-circle'></i> DB Error"; 
        }
    } else { 
        $msg = "<i class='fa fa-times-circle'></i> Empty Fields"; 
    }
}

if (isset($_POST['reset_pin'])) {
    $target_user = trim($_POST['username_to_reset_pin']);
    if (!empty($target_user)) {
        $default_pin = password_hash("1234", PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET pin = ? WHERE username = ?");
        if ($stmt) {
            $stmt->bind_param("ss", $default_pin, $target_user); 
            $stmt->execute();
            if ($stmt->affected_rows > 0) { 
                $msg = "<i class='fa fa-unlock'></i> Security PIN reset to '1234' for user '$target_user'!"; 
            } else { 
                $msg = "<i class='fa fa-times-circle'></i> Error: User not found."; 
            }
            $stmt->close();
        } else { 
            $msg = "<i class='fa fa-times-circle'></i> DB Error"; 
        }
    } else { 
        $msg = "<i class='fa fa-times-circle'></i> Empty Fields"; 
    }
}

// --- SEND PUSH NOTIFICATION ---
if (isset($_POST['send_manual_push'])) {
    $push_title = trim($_POST['push_title']); 
    $push_msg = trim($_POST['push_msg']); 
    $push_img = trim($_POST['push_img']);
    
    if (!empty($push_title) && !empty($push_msg)) {
        $app_id = "c1a8b869-a2da-472a-ab0f-891652da2498";
        $rest_api_key = "YOUR_ONESIGNAL_API_KEY";
        
        $fields = array(
            'app_id' => $app_id, 
            'included_segments' => array('All'), 
            'contents' => array("en" => $push_msg), 
            'headings' => array("en" => $push_title), 
            'url' => 'https://secure-talk.42web.io/', 
            'chrome_web_icon' => 'https://secure-talk.42web.io/icons/icon-192.png'
        );
        
        if (!empty($push_img)) { 
            $push_img = str_replace("http://", "https://", $push_img); 
            $fields['big_picture'] = $push_img; 
            $fields['chrome_web_image'] = $push_img; 
            $fields['ios_attachments'] = array("id1" => $push_img); 
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json; charset=utf-8', 'Authorization: Basic ' . $rest_api_key));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE); 
        curl_setopt($ch, CURLOPT_HEADER, FALSE); 
        curl_setopt($ch, CURLOPT_POST, TRUE); 
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields)); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE); 
        curl_setopt($ch, CURLOPT_TIMEOUT, 15); 
        
        $response = curl_exec($ch); 
        $curl_err = curl_error($ch); 
        curl_close($ch);
        
        if ($response === FALSE) { 
            $msg = "<i class='fa fa-wifi'></i> Connection Failed: API Timeout (" . $curl_err . ")"; 
        } else {
            $res_data = json_decode($response, true);
            if (isset($res_data['id']) && !isset($res_data['errors'])) { 
                $msg = "<i class='fa fa-paper-plane'></i> Success! Broadcast Sent."; 
            } else { 
                $msg = "<i class='fa fa-exclamation-circle'></i> OneSignal Error: " . htmlspecialchars($response); 
            }
        }
    } else { 
        $msg = "<i class='fa fa-exclamation-circle'></i> Title and Message are required!"; 
    }
}

// --- RADAR API ---
if (isset($_GET['clear_radar_data'])) { 
    $conn->query("TRUNCATE TABLE active_sessions"); 
    echo json_encode(['status' => 'cleared']); 
    exit; 
}
if (isset($_GET['trigger_radar'])) { 
    trigger_pusher('chat_channel', 'radar_ping', ['action' => 'scan_now']); 
    echo json_encode(['status' => 'ping_sent']); 
    exit; 
}
if (isset($_GET['fetch_terminal_data'])) {
    header('Content-Type: application/json');
    $res = $conn->query("SELECT username, ip_address, device_info, lat, lng FROM active_sessions WHERE last_activity > NOW() - INTERVAL 1 MINUTE ORDER BY last_activity DESC");
    $data = []; 
    if ($res) { 
        while($row = $res->fetch_assoc()) { 
            $data[] = $row; 
        } 
    } 
    echo json_encode($data); 
    exit;
}


// --- CLOUDINARY STATS (refresh par fresh data) ---
$cloud_media = ['image'=>0,'audio'=>0,'video'=>0,'file'=>0,'total'=>0];
$cm = $conn->query("SELECT type, COUNT(*) c FROM messages WHERE media_path LIKE '%cloudinary.com%' GROUP BY type");
if ($cm) while($r=$cm->fetch_assoc()){ if(isset($cloud_media[$r['type']])) $cloud_media[$r['type']]=(int)$r['c']; $cloud_media['total']+=(int)$r['c']; }
$cloud_usage = null;
$cache_file = sys_get_temp_dir() . '/st_cloudinary_usage.json';
if (file_exists($cache_file) && time()-filemtime($cache_file) < 300) $cloud_usage = json_decode(file_get_contents($cache_file), true);
if (!$cloud_usage) {
$cloud_name = 'YOUR_VALUE_HERE'; 
    $api_key = 'YOUR_VALUE_HERE'; 
    $api_secret = 'YOUR_VALUE_HERE'; 
    $ch = curl_init("https://api.cloudinary.com/v1_1/" . $cloud_name . "/usage");
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_USERPWD=>$api_key.":".$api_secret,CURLOPT_TIMEOUT=>8]);
    $out = curl_exec($ch); curl_close($ch);
    $cloud_usage = $out ? json_decode($out,true) : null;
    if ($cloud_usage) @file_put_contents($cache_file, json_encode($cloud_usage));
}

// --- STATS ---
$u_count = $conn->query("SELECT count(*) as total FROM users")->fetch_assoc()['total'];
$m_count = $conn->query("SELECT count(*) as total FROM messages")->fetch_assoc()['total'];

function formatSize($bytes) {
    if ($bytes >= 1073741824) { return number_format($bytes / 1073741824, 2) . ' GB'; }
    elseif ($bytes >= 1048576) { return number_format($bytes / 1048576, 2) . ' MB'; }
    elseif ($bytes >= 1024) { return number_format($bytes / 1024, 2) . ' KB'; }
    else { return $bytes . ' bytes'; }
}

$uploads_size_bytes = 0;
if (is_dir('uploads')) { 
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator('uploads', FilesystemIterator::SKIP_DOTS)) as $object){ 
        $uploads_size_bytes += $object->getSize(); 
    } 
}
$uploads_size = formatSize($uploads_size_bytes);

$db_size_query = $conn->query("SELECT SUM(data_length + index_length) AS size FROM information_schema.TABLES WHERE table_schema = DATABASE()");
$db_size_bytes = $db_size_query->fetch_assoc()['size'] ?? 0;
$db_size = formatSize($db_size_bytes);
?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <meta name="author" content="Sarfaraj Khan">
    <link rel="author" href="https://sarfaraj-portfolio.page.gd">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #0b141a; color: #e9edef; font-family: sans-serif; margin: 0; padding: 20px; }
        .nav { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #2a3942; padding-bottom: 15px; margin-bottom: 25px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; }
        .card { background: #1f2c33; padding: 20px; border-radius: 12px; border: 1px solid #2a3942; }
        .stat-num { font-size: 35px; font-weight: bold; color: #00a884; }
        input, button, textarea { width: 100%; padding: 12px; margin-top: 10px; border-radius: 8px; border: none; box-sizing: border-box; }
        input, textarea { background: #2a3942; color: white; border: 1px solid #3b4a54; font-family: sans-serif; resize: vertical; }
        .btn-g { background: #00a884; color: white; font-weight: bold; cursor: pointer; transition: 0.2s; } 
        .btn-g:active { transform: scale(0.98); }
        .btn-r { background: #f15c5c; color: white; font-weight: bold; cursor: pointer; transition: 0.2s; } 
        .btn-r:active { transform: scale(0.98); }
        .btn-warn { background: #ffbc00; color: black; font-weight: bold; cursor: pointer; transition: 0.2s; } 
        .btn-warn:active { transform: scale(0.98); }
        .btn-blue { background: #00C6FF; color: black; font-weight: bold; cursor: pointer; transition: 0.2s; } 
        .btn-blue:active { transform: scale(0.98); }
        .user-list { max-height: 200px; overflow-y: auto; margin-top: 10px; background: #2a3942; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; } 
        td { padding: 10px; border-bottom: 1px solid #1f2c33; font-size: 14px; }
        .maint-box { border: 2px solid <?php echo $is_maint_active ? '#ffbc00' : '#00a884'; ?>; }
        .push-box { border: 1px solid #00a884; box-shadow: 0 0 10px rgba(0, 168, 132, 0.1); }
        h3 i { margin-right: 8px; }
    </style>
</head>
<body>
    <div class="nav">
        <h2><i class="fa fa-user-shield"></i> Admin Master Panel</h2>
        <a href="?logout=1" style="color:#f15c5c; text-decoration:none; font-weight:bold;"><i class="fa fa-sign-out-alt"></i> LOGOUT</a>
    </div>

    <?php if(isset($msg)) echo "<p style='background:#2a3942; border-left:5px solid #00a884; padding:15px; border-radius:5px; text-align:center;'>$msg</p>"; ?>

    <div class="grid">
        <div class="card" style="text-align:center;">
            <span style="color:#8696a0;"><i class="fa fa-users"></i> Total Users</span>
            <div class="stat-num"><?php echo $u_count; ?></div>
        </div>
        <div class="card" style="text-align:center;">
            <span style="color:#8696a0;"><i class="fa fa-comments"></i> Messages</span>
            <div class="stat-num"><?php echo $m_count; ?></div>
        </div>
        <div class="card" style="text-align:center;">
            <span style="color:#8696a0;"><i class="fa fa-hdd"></i> Storage Used</span>
            <div style="font-size: 15px; margin-top: 15px; text-align: left; padding: 0 15px;">
                <div style="margin-bottom: 10px; border-bottom: 1px solid #2a3942; padding-bottom: 5px;">
                    <i class="fa fa-folder-open"></i> Uploads: <span style="color:#00C6FF; font-weight:bold; float:right;"><?php echo $uploads_size; ?></span>
                </div>
                <div>
                    <i class="fa fa-database"></i> Database: <span style="color:#00a884; font-weight:bold; float:right;"><?php echo $db_size; ?></span>
                </div>
            </div>
        </div>

        <div class="card" style="text-align:center;">
            <span style="color:#8696a0;"><i class="fa fa-cloud"></i> Cloudinary Data</span>
            <div class="stat-num"><?php echo $cloud_media['total']; ?></div>
            <div style="font-size:13px;color:#8696a0;">linked files &middot; image <?php echo $cloud_media['image']; ?> &middot; audio <?php echo $cloud_media['audio']; ?> &middot; video <?php echo $cloud_media['video']; ?> &middot; file <?php echo $cloud_media['file']; ?></div>
            <?php if(!empty($cloud_usage['storage']['usage'])): ?>
            <div style="font-size:13px;margin-top:8px;">Storage: <b style="color:#00C6FF;"><?php echo formatSize($cloud_usage['storage']['usage']); ?></b><?php if(!empty($cloud_usage['credits']['usage'])): ?> &middot; Credits: <b style="color:#00a884;"><?php echo round($cloud_usage['credits']['usage'],2); ?></b><?php endif; ?></div>
            <?php endif; ?>
        </div>
    </div>
    <br>
    <div class="grid">
        
        <div class="card">
            <h3 style="margin-top:0;"><i class="fa fa-cogs"></i> System Tools</h3>
            <form method="POST">
                <button type="submit" name="backup_db" class="btn-g" style="background: #0D47A1;"><i class="fa fa-download"></i> Download Database Backup (.sql)</button>
            </form>
            <hr style="border:0; border-top:1px solid #2a3942; margin:15px 0;">
            
            <h3 style="color:#ffbc00; margin-top:0;"><i class="fa fa-shield-alt"></i> IP Firewall</h3>
            <p style="font-size:11px; color:#8696a0;">Block malicious IP addresses from accessing the app:</p>
            <form method="POST" style="display:flex; gap:10px;">
                <input type="text" name="ip_to_ban" placeholder="Enter IP Address" required style="flex:1;">
                <button type="submit" name="ban_ip" class="btn-r" style="width:auto; padding: 12px 20px;"><i class="fa fa-ban"></i> Ban</button>
            </form>
            
            <?php if(!empty($banned_ips)): ?>
            <div style="margin-top:15px; max-height:120px; overflow-y:auto; background:#2a3942; border-radius:8px; padding:10px;">
                <?php foreach($banned_ips as $bip): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:5px 0; border-bottom:1px solid #1f2c33;">
                    <span style="font-size:13px; color:#ff5252;"><i class="fa fa-ban"></i> <?php echo htmlspecialchars($bip); ?></span>
                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="ip_to_unban" value="<?php echo htmlspecialchars($bip); ?>">
                        <button type="submit" name="unban_ip" style="background:none; border:none; color:#00a884; cursor:pointer; padding:0; width:auto; margin:0;"><i class="fa fa-times"></i> Unban</button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="card push-box">
            <h3 style="color:#00a884; margin-top:0;"><i class="fa fa-bullhorn"></i> Broadcast Notification</h3>
            <p style="font-size:12px; color:#8696a0;">Send a manual push notification to all subscribed users.</p>
            <form method="POST">
                <input type="text" name="push_title" placeholder="Title (e.g. New Update!)" required>
                <textarea name="push_msg" placeholder="Message content..." rows="2" required></textarea>
                <input type="url" name="push_img" placeholder="Image URL (Optional)">
                <button type="submit" name="send_manual_push" class="btn-g" style="background: #008f6f; margin-top:15px;"><i class="fa fa-paper-plane"></i> Send Broadcast Push</button>
            </form>
        </div>

        <div class="card maint-box">
            <h3 style="margin-top:0;"><i class="fa fa-wrench"></i> Maintenance</h3>
            <p style="font-size:12px; color:#8696a0;">Chat ko On/Off karne ke liye.</p>
            <form method="POST">
                <?php if($is_maint_active): ?>
                    <button type="submit" name="toggle_maint" class="btn-g"><i class="fa fa-play"></i> TURN OFF MAINTENANCE (GO LIVE)</button>
                <?php else: ?>
                    <button type="submit" name="toggle_maint" class="btn-warn"><i class="fa fa-pause"></i> ACTIVATE MAINTENANCE MODE</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h3 style="margin-top:0;"><i class="fa fa-users-cog"></i> Manage User</h3>
            <form method="POST">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="add_u" class="btn-g"><i class="fa fa-user-plus"></i> Create User</button>
            </form>
            
            <hr style="border:0; border-top:1px solid #2a3942; margin:15px 0;">
            <p style="font-size:11px; color:#8696a0;"><i class="fa fa-key"></i> Change User Password:</p>
            <form method="POST">
                <input type="text" name="username_to_change" placeholder="Username" required>
                <input type="password" name="new_password" placeholder="New Password" required>
                <button type="submit" name="change_pass" class="btn-warn" style="color: #000;"><i class="fa fa-save"></i> Change Password</button>
            </form>

            <hr style="border:0; border-top:1px solid #2a3942; margin:15px 0;">
            <p style="font-size:11px; color:#8696a0;"><i class="fa fa-unlock-alt"></i> Reset User Security PIN:</p>
            <form method="POST">
                <input type="text" name="username_to_reset_pin" placeholder="Username" required>
                <button type="submit" name="reset_pin" class="btn-blue"><i class="fa fa-unlock"></i> Reset PIN</button>
            </form>

            <hr style="border:0; border-top:1px solid #2a3942; margin:15px 0;">
            <p style="font-size:11px; color:#8696a0;"><i class="fa fa-user-times"></i> Delete Single User:</p>
            <form method="POST">
                <input type="text" name="username_to_delete" placeholder="Username to delete" required>
                <input type="text" name="confirm_delete" placeholder="Confirm karne ke liye DELETE type karo" required>
                <button type="submit" name="only_delete_user" class="btn-r" style="opacity:0.8;"><i class="fa fa-user-minus"></i> Delete User Only</button>
            </form>

            <hr style="border:0; border-top:1px solid #2a3942; margin:15px 0;">
            <p style="font-size:11px; color:#8696a0;"><i class="fa fa-trash"></i> Delete Single User Messages:</p>
            <form method="POST">
                <input type="text" name="username_messages_delete" placeholder="Username" required>
                <input type="text" name="confirm_delete" placeholder="Confirm karne ke liye DELETE type karo" required>
                <button type="submit" name="delete_user_messages" class="btn-r" style="opacity:0.8;"><i class="fa fa-trash"></i> Delete User Messages</button>
            </form>
        </div>

 <!-- ========================================== -->
     <div class="card" style="border: 1px solid #2196F3; box-shadow: 0 0 15px rgba(33, 150, 243, 0.1);">
            <h3 style="color:#2196F3; margin-top:0; font-size: 16px;"><i class="fa fa-user-shield"></i> Privacy Curtain</h3>
            <p style="font-size:11px; color:#8696a0; margin-bottom: 12px;">Screen blur lock control: <b style="color:<?php echo file_exists('privacy_mode.flag') ? '#f15c5c' : '#00a884'; ?>"><?php echo file_exists('privacy_mode.flag') ? 'ON' : 'OFF'; ?></b></p>
            
            <div style="display: flex; gap: 10px;">
                <form method="POST" style="flex: 1; margin: 0;">
                    <input type="hidden" name="privacy_status" value="on">
                    <button type="submit" name="toggle_privacy" class="btn-r" style="background: #d32f2f; width: 100%; padding: 10px; font-size: 13px;"><i class="fa fa-lock"></i> Enable</button>
                </form>
                <form method="POST" style="flex: 1; margin: 0;">
                    <input type="hidden" name="privacy_status" value="off">
                    <button type="submit" name="toggle_privacy" class="btn-g" style="background: #00a884; width: 100%; padding: 10px; font-size: 13px;"><i class="fa fa-unlock"></i> Disable</button>
                </form>
            </div>
        </div>
        <!-- ========================================== -->       
        
        
        
        
        
        <div class="card">
            <h3 style="margin-top:0;"><i class="fa fa-image"></i> Wallpaper</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="file" name="bg" required>
                <button type="submit" class="btn-g"><i class="fa fa-upload"></i> Upload & Apply</button>
            </form>
            <hr style="border:0; border-top:1px solid #2a3942; margin:15px 0;">
            <h3 style="color:#f15c5c; margin-top:0;"><i class="fa fa-radiation"></i> Danger Zone</h3>
            <form method="POST" onsubmit="return this.confirm_delete.value==='DELETE' && confirm('Pakka? Sab chats aur data delete ho jayega!')">
                <input type="text" name="confirm_delete" placeholder="Confirm karne ke liye DELETE type karo" autocomplete="off" required>
                <button type="submit" name="clear_chat" class="btn-r"><i class="fa fa-bomb"></i> CLEAR ALL DATA & CHATS</button>
            </form>
        </div>

        <div class="card" style="border: 1px solid #f15c5c;">
            <h3 style="color:#f15c5c; margin-top:0;"><i class="fa fa-dumpster-fire"></i> Wipe User & Data</h3>
            <p style="font-size:11px; color:#8696a0;">User + Messages delete karein:</p>
            <form method="POST">
                <input type="text" name="username_to_wipe" placeholder="Username to wipe" required>
                <input type="password" name="del_pass" placeholder="Confirm Pass" required>
                <input type="text" name="confirm_delete" placeholder="Confirm karne ke liye DELETE type karo" autocomplete="off" required>
                <button type="submit" name="wipe_user_data" class="btn-r"><i class="fa fa-skull-crossbones"></i> Wipe Everything</button>
            </form>
        </div>
        
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin-top:0;"><i class="fa fa-list-alt"></i> User List</h3>
                <form method="POST" style="margin: 0; width: auto;">
                    <button type="submit" name="export_users" class="btn-blue" style="margin: 0; padding: 6px 12px; font-size: 12px;"><i class="fa fa-download"></i> Export CSV</button>
                </form>
            </div>
            <div class="user-list">
                <table>
                    <?php 
                    $res = $conn->query("SELECT username FROM users ORDER BY id DESC");
                    if($res) {
                        while($row = $res->fetch_assoc()): ?>
                        <tr><td><i class="fa fa-user" style="color: #8696a0; margin-right: 8px;"></i> <?php echo htmlspecialchars($row['username']); ?></td></tr>
                        <?php endwhile; 
                    } ?>
                </table>
            </div>
        </div>
        
        <div class="card" style="border: 1px solid #00C6FF; box-shadow: 0 0 15px rgba(0, 198, 255, 0.1);">
            <h3 style="color:#00C6FF; margin-top:0;"><i class="fa fa-satellite-dish"></i> Secure Radar Terminal</h3>
            
            <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                <button onclick="syncTerminal()" class="btn-g" style="background: #0D47A1; flex: 1; border-radius: 6px;">
                    <i class="fa fa-crosshairs"></i> Sync Live Users
                </button>
                <button onclick="clearTerminal()" class="btn-r" style="background: #d32f2f; flex: 1; border-radius: 6px;">
                    <i class="fa fa-trash-alt"></i> Clear Data
                </button>
            </div>
            
            <div id="terminalScreen" style="background: #050505; color: #0f0; font-family: monospace; padding: 15px; border-radius: 8px; height: 300px; overflow-y: auto; font-size: 13px; border: 1px solid #333; text-align: left;">
                <div style="color: #fff;">> Terminal Ready. Awaiting manual radar sweep...</div>
            </div>
        </div>

<script>
function syncTerminal() {
    let term = document.getElementById('terminalScreen');
    term.innerHTML += '<br><span style="color: #ffbc00;">> Broadcasting radar ping to all devices...</span>'; 
    term.scrollTop = term.scrollHeight;
    
    fetch('?trigger_radar=1').then(r => r.json()).then(() => {
        term.innerHTML += '<br><span style="color: #00C6FF;">> Ping sent. Waiting for devices to report back...</span>'; 
        term.scrollTop = term.scrollHeight;
        
        setTimeout(() => {
            fetch('?fetch_terminal_data=1').then(res => res.json()).then(data => {
                term.innerHTML += '<br><span style="color: #00a884;">> Scan Complete. ' + data.length + ' targets responded.</span><br>';
                if(data.length === 0) { 
                    term.innerHTML += '<span style="color: #f15c5c;">> No active signatures detected.</span><br>'; 
                } else {
                    data.forEach(u => {
                        let mapLink = (u.lat !== 'Blocked' && u.lat !== 'Checking...' && u.lat !== 'Unsupported') ? `<a href="https://www.google.com/maps?q=${u.lat},${u.lng}" target="_blank" style="color: #00C6FF; text-decoration: underline;">View Map</a>` : `<span style="color: #f15c5c;">GPS Blocked / Off</span>`;
                        
                        // FIX: XSS Protection (Device Info ko safe banaya gaya hai yahan)
                        let safeDevice = u.device_info ? u.device_info.replace(/[&<>'"]/g, tag => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'}[tag])).substring(0, 70) : "Unknown";
                        
                        term.innerHTML += `<div style="border-left: 2px solid #0f0; padding-left: 10px; margin-top: 10px; margin-bottom: 10px; word-break: break-all;"><span style="color: #fff;">USER:</span> <b>${u.username}</b><br><span style="color: #fff;">IP:</span> ${u.ip_address}<br><span style="color: #fff;">LOC:</span> [${u.lat}, ${u.lng}] - ${mapLink}<br><span style="color: #fff;">SYS:</span> <span style="color: #888;">${safeDevice}...</span></div>`;
                    });
                }
                term.scrollTop = term.scrollHeight;
            });
        }, 4000); 
    }).catch(() => { term.innerHTML += '<br><span style="color: #f15c5c;">> Radar ping failed. Dobara try karo.</span>'; });
}

function clearTerminal() {
    let term = document.getElementById('terminalScreen');
    term.innerHTML += '<br><span style="color: #ffbc00;">> Requesting database wipe...</span>'; 
    term.scrollTop = term.scrollHeight;
    
    if(confirm("Are you sure? This will delete all tracked IPs and Locations from the database (Chats and Users will be safe).")) {
        fetch('?clear_radar_data=1').then(res => res.json()).then(data => {
            if(data.status === 'cleared') {
                term.innerHTML += '<br><span style="color: #00a884;">> SUCCESS: All tracking data wiped securely.</span>'; 
                term.scrollTop = term.scrollHeight;
                setTimeout(() => { 
                    term.innerHTML = '<div style="color: #fff;">> System Memory Cleared. Terminal Ready.</div>'; 
                }, 2000);
            }
        });
    } else { 
        term.innerHTML += '<br><span style="color: #f15c5c;">> Operation aborted by Admin.</span>'; 
        term.scrollTop = term.scrollHeight; 
    }
}
</script>     
    </div>
</body>
</html>
