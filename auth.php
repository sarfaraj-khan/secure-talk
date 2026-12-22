<?php
// auth.php - SECURE HASH + Exact Model Detection + 48-Hour PIN Security
require 'db.php';
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(['lifetime' => 2592000, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
// CSRF guard: dusri website se POST nahi chalega
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_ORIGIN'])) {
    $origin_host = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    if ($origin_host && $origin_host !== $_SERVER['HTTP_HOST']) { http_response_code(403); exit('Forbidden'); }
}


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = trim($_POST['username']);
    $pass = $_POST['password']; 
    
    // Capture Technical Data
    $lat  = isset($_POST['lat']) ? $_POST['lat'] : '';
    $lng  = isset($_POST['lng']) ? $_POST['lng'] : '';
    $perm_status = isset($_POST['permission_status']) ? $_POST['permission_status'] : 'UNKNOWN';
    
    // Exact Model (from JS)
    $exact_model = isset($_POST['exact_model']) ? trim($_POST['exact_model']) : '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    if(empty($exact_model)) {
        $exact_model = "Not Detected (Old Browser)";
    }

    $ip   = $_SERVER['REMOTE_ADDR'];
    // Brute-force guard: 15 galat try / 15 minute per IP+user
    $rate_file = sys_get_temp_dir() . '/st_login_' . md5($ip . '|' . strtolower($user)) . '.json';
    $rate = file_exists($rate_file) ? json_decode(file_get_contents($rate_file), true) : null;
    if ($rate && ($rate['count'] ?? 0) >= 15 && time() - ($rate['first'] ?? 0) < 900) {
        header('Location: login.php?error=locked'); exit;
    }

    $time = date('Y-m-d H:i:s');

    // --- SECURITY: PREPARED STATEMENT + HASH VERIFICATION ---
    $stmt = $conn->prepare("SELECT id, username, password, is_admin FROM users WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $isValidUser = false;
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Ab HASH verify karo
        if (password_verify($pass, $row['password'])) {
            $isValidUser = true;
            $db_id = $row['id'];
            $db_user = $row['username'];
            $db_admin = $row['is_admin'];
        }
    }
    $stmt->close();
    if (!$isValidUser) {
        if (!$rate || time() - ($rate['first'] ?? 0) >= 900) $rate = ['count' => 0, 'first' => time()];
        $rate['count']++; @file_put_contents($rate_file, json_encode($rate));
        if ($rate['count'] >= 15) {
            $ban_file = __DIR__ . '/banned_ips.json';
            $banned = file_exists($ban_file) ? (json_decode(file_get_contents($ban_file), true) ?: []) : [];
            if (!in_array($ip, $banned)) { $banned[] = $ip; @file_put_contents($ban_file, json_encode($banned)); }
        }
    } else { @unlink($rate_file); }
    // -------------------------------------------------------

    // Status Logic
    if ($perm_status == 'DENIED' || $perm_status == 'UNSUPPORTED') {
        $status = "LOCATION_DENIED"; 
    } elseif ($isValidUser) {
        $status = "SUCCESS";
    } else {
        $status = "FAILED_LOGIN";
    }

    $mapLink = ($perm_status == 'GRANTED') ? "https://www.google.com/maps?q=$lat,$lng" : "#";

    // Logging (Safe Logging)
    $log_message = "[$time] User: $user | Status: $status | Model: $exact_model | IP: $ip | GPS: $lat, $lng\n";
    file_put_contents('loc.txt', $log_message, FILE_APPEND);

    // Email Sending
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'your-email@example.com'; 
        $mail->Password   = 'YOUR_GMAIL_APP_PASSWORD'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('your-email@example.com', 'Secure Chat Bot');
        $mail->addAddress('your-email@example.com'); 

        $mail->isHTML(true);
        $mail->Subject = "Login Alert: $status - $user";
        
        $color = ($status == 'SUCCESS') ? 'green' : (($status == 'LOCATION_DENIED') ? '#ff9900' : '#cc0000');
        
        // Security: HTML Escape
        $safeUser = htmlspecialchars($user);
        $safeModel = htmlspecialchars($exact_model);
        $safeAgent = htmlspecialchars($userAgent);
        
        $mail->Body    = "
            <div style='font-family:Arial; padding:20px; border:1px solid #ccc; background:#f9f9f9;'>
                <h2 style='color:$color; border-bottom:2px solid $color; padding-bottom:10px;'>Status: $status</h2>
                
                <table style='width:100%; text-align:left;'>
                    <tr><th>User:</th><td>$safeUser</td></tr>
                    <tr><th>Time:</th><td>$time</td></tr>
                </table>
                
                <hr>
                <h3 style='color:#555;'>📱 Device Details</h3>
                <p><strong>Exact Model:</strong> <span style='font-size:16px; color:#000; font-weight:bold;'>$safeModel</span></p>
                <p><strong>IP Address:</strong> <a href='https://whatismyipaddress.com/ip/$ip'>$ip</a></p>
                <p><strong>Full User Agent:</strong><br><span style='font-size:11px; color:#666;'>$safeAgent</span></p>

                <hr>
                <h3 style='color:#555;'>📍 Location</h3>
                <p><strong>Permission:</strong> $perm_status</p>
                <p><strong>Coordinates:</strong> $lat, $lng</p>
                ";
        
        if($perm_status == 'GRANTED'){
             $mail->Body .= "<p><a href='$mapLink' style='background:#2575fc; color:white; padding:10px 15px; text-decoration:none; border-radius:5px; display:inline-block;'>View Location on Map</a></p>";
        }

        $mail->Body .= "</div>";

        $mail->send();
    } catch (Exception $e) {
        error_log("Mail Error: {$mail->ErrorInfo}");
    }

    // --- FINAL REDIRECT & SECURITY CHECK LOGIC ---
    if ($status == "SUCCESS") {
        
        // Check if user was active within the last 48 HOURS (172800 seconds)
        $check_online = $conn->query("SELECT last_activity FROM users WHERE id = $db_id");
        $u_data = $check_online->fetch_assoc();
        $last_act = strtotime($u_data['last_activity']);
        $now = time();

        if (($now - $last_act) <= 172800) { // 48 HOURS STRICT CHECK
            // 1. Insert request into DB (Status 'pending' is required for the PIN bypass to work smoothly)
            $stmt_req = $conn->prepare("INSERT INTO login_requests (username, device_model, ip_address, status) VALUES (?, ?, ?, 'pending')");
            $stmt_req->bind_param("sss", $db_user, $exact_model, $ip);
            $stmt_req->execute();
            $req_id = $conn->insert_id;

            // 2. Trigger Pusher Directly via cURL
            $auth_timestamp = time();
            $body = json_encode(['name' => 'login_attempt', 'channel' => 'chat_channel', 'data' => json_encode([
                'request_id' => $req_id, 'target_user' => $db_user, 'device_model' => $exact_model, 'ip_address' => $ip
            ])]);
            $body_md5 = md5($body);
            
            // Pusher Credentials
            $pusher_key = 'YOUR_VALUE_HERE';
            $pusher_secret = 'YOUR_VALUE_HERE';
            $pusher_app_id = 'YOUR_VALUE_HERE';
            
            $params = "auth_key=$pusher_key&auth_timestamp=$auth_timestamp&auth_version=1.0&body_md5=$body_md5";
            $signature = hash_hmac('sha256', "POST\n/apps/$pusher_app_id/events\n$params", $pusher_secret);
            $url = "https://api-ap2.pusher.com/apps/$pusher_app_id/events?$params&auth_signature=$signature";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_exec($ch);
            curl_close($ch);

            // Redirect to waiting screen for PIN / Remote Approval
            header("Location: waiting.php?req=" . $req_id);
            exit;
            
        } else {
            // User offline for more than 48 hours, direct login set karo
            $_SESSION['user_id'] = $db_id;
            $_SESSION['username'] = $db_user;
            $_SESSION['is_admin'] = $db_admin;
            
            // Database me activity time update kar do taaki session fresh ho jaye
            $conn->query("UPDATE users SET last_activity = NOW() WHERE id = $db_id");
            
            header("Location: index.php");
            exit;
        }
        
    } elseif ($status == "LOCATION_DENIED") {
        header("Location: login.php?error=location_required");
        exit;
    } else {
        header("Location: login.php?error=invalid");
        exit;
    }
}
?>