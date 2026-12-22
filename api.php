<?php
// api.php - Final Version (Smart Delete Logic Fixed)
// Features: Encryption, Pusher Hybrid, Optimistic UI Support, Delete Sync (No Glitch)

// Start Output Buffering
ob_start();
require 'db.php';
// Login yaad rahe: browser band karke kholo to phir login na mange (30 din)
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(['lifetime' => 2592000, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
// CSRF guard: dusri website se POST nahi chalega
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_ORIGIN'])) {
    $origin_host = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    if ($origin_host && $origin_host !== $_SERVER['HTTP_HOST']) { http_response_code(403); exit('Forbidden'); }
}

ob_clean(); // Clear any previous output
header('Content-Type: application/json');



if(isset($_POST['mark_offline_beacon'])) {
    if(isset($_SESSION['username'])) {
        $user = $conn->real_escape_string($_SESSION['username']);
        $ip = $_SERVER['REMOTE_ADDR'];
        
        $check_last = $conn->query("SELECT action FROM activity_logs WHERE username='$user' ORDER BY id DESC LIMIT 1");
        $last_action = ($check_last && $check_last->num_rows > 0) ? $check_last->fetch_assoc()['action'] : '';
        
        if($last_action !== 'Offline') {
            $conn->query("INSERT INTO activity_logs (username, action, ip_address) VALUES ('$user', 'Offline', '$ip')");
        }
    }
    exit;
}



// --- 1. CONFIGURATION & SECURITY ---
define('ENCRYPTION_KEY', 'Strong_Password_Change_Me_Immediately_123'); 
define('CIPHER_METHOD', 'aes-256-cbc');

// --- PUSHER CREDENTIALS ---
define('PUSHER_APP_ID', 'YOUR_VALUE_HERE');
define('PUSHER_KEY', 'YOUR_VALUE_HERE');
define('PUSHER_SECRET', 'YOUR_VALUE_HERE');
define('PUSHER_CLUSTER', 'ap2');

// --- HELPER FUNCTIONS ---

function encrypt_msg($data) {
    $ivLength = openssl_cipher_iv_length(CIPHER_METHOD);
    $iv = openssl_random_pseudo_bytes($ivLength);
    $encrypted = openssl_encrypt($data, CIPHER_METHOD, ENCRYPTION_KEY, 0, $iv);
    return base64_encode($encrypted . '::' . $iv);
}

function decrypt_msg($data) {
    if (strpos(base64_decode($data), '::') === false) return $data;
    list($encrypted_data, $iv) = explode('::', base64_decode($data), 2);
    return openssl_decrypt($encrypted_data, CIPHER_METHOD, ENCRYPTION_KEY, 0, $iv);
}

function trigger_pusher($channel, $event, $data) {
    $path = "/apps/" . PUSHER_APP_ID . "/events";
    $auth_timestamp = time();
    $auth_version = '1.0';
    $body = json_encode(['name' => $event, 'channel' => $channel, 'data' => json_encode($data)]);
    $body_md5 = md5($body);

    $params = "auth_key=" . PUSHER_KEY . 
              "&auth_timestamp=" . $auth_timestamp . 
              "&auth_version=" . $auth_version . 
              "&body_md5=" . $body_md5;

    $signature = hash_hmac('sha256', "POST\n$path\n$params", PUSHER_SECRET);
    $url = "https://api-" . PUSHER_CLUSTER . ".pusher.com" . $path . "?" . $params . "&auth_signature=" . $signature;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_exec($ch);
    curl_close($ch);
}









mysqli_report(MYSQLI_REPORT_OFF);


// --- PUSHER WEBHOOK: presence se activity log instant Online/Offline ---
// (Pusher dashboard me webhook URL set karna hota hai, signature se verify hota hai)
if (isset($_GET['pusher_webhook'])) {
    $body = file_get_contents('php://input');
    $sig = $_SERVER['HTTP_X_PUSHER_SIGNATURE'] ?? '';
    $key = $_SERVER['HTTP_X_PUSHER_KEY'] ?? '';
    $expected = hash_hmac('sha256', $body, PUSHER_SECRET);
    if ($key !== PUSHER_KEY || !hash_equals($expected, $sig)) {
        http_response_code(403);
        exit;
    }
    $payload = json_decode($body, true);
    foreach (($payload['events'] ?? []) as $ev) {
        if (($ev['channel'] ?? '') !== 'presence-chat') continue;
        $who = $conn->real_escape_string($ev['user_id'] ?? '');
        if ($who === '') continue;
        $action = null;
        if ($ev['name'] === 'member_added') $action = 'Online';
        if ($ev['name'] === 'member_removed') $action = 'Offline';
        if (!$action) continue;
        $chk = $conn->query("SELECT action FROM activity_logs WHERE username='$who' ORDER BY id DESC LIMIT 1");
        $last = ($chk && $chk->num_rows > 0) ? $chk->fetch_assoc()['action'] : null;
        if ($last !== $action) {
            $conn->query("INSERT INTO activity_logs (username, action, ip_address) VALUES ('$who', '$action', 'Pusher-Presence')");
        }
    }
    http_response_code(200);
    echo 'ok';
    exit;
}

if (!isset($_SESSION['user_id'])) { 
    echo json_encode(["logout" => true]); 
    exit; 
}

$uid = $_SESSION['user_id'];
$uname = $_SESSION['username'];

// --- PUSHER PRESENCE AUTH (online status instant, polling par load nahi) ---
if (isset($_GET['pusher_auth'])) {
    $socket_id = $_POST['socket_id'] ?? '';
    $channel_name = $_POST['channel_name'] ?? '';
    if ($channel_name !== 'presence-chat' || !preg_match('/^[0-9]+\.[0-9]+$/', $socket_id)) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    $user_data = json_encode(['user_id' => $uname, 'user_info' => ['name' => $uname]]);
    $signature = hash_hmac('sha256', $socket_id . ':' . $channel_name . ':' . $user_data, PUSHER_SECRET);
    header('Content-Type: application/json');
    echo json_encode(['auth' => PUSHER_KEY . ':' . $signature, 'channel_data' => $user_data]);
    exit;
}


// --- 2. POST REQUESTS (User Actions) ---





// --- SECURITY: RESOLVE LOGIN REQUEST ---
if (isset($_POST['resolve_login']) && isset($_POST['request_id']) && isset($_POST['status'])) {
    $req_id = intval($_POST['request_id']);
    $status = $_POST['status']; 
    $stmt = $conn->prepare("SELECT username FROM login_requests WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $req_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        // Call details koi delete nahi kar sakta (sirf admin)
        if ($row['type'] === 'call') {
            echo json_encode(['status' => 'error', 'message' => 'Call details delete nahi hoti']);
            exit;
        }
        $target_user = $row['username'];
        if ($target_user === $uname) {
            $update = $conn->prepare("UPDATE login_requests SET status = ? WHERE id = ?");
            $update->bind_param("si", $status, $req_id);
            if($update->execute()) {
                trigger_pusher('chat_channel', 'login_resolved', [
                    'request_id' => $req_id, 'status' => $status, 'target_user' => $target_user
                ]);
                echo json_encode(['status' => 'success']);
                exit;
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized!']); exit;
        }
    }
    echo json_encode(['status' => 'error', 'message' => 'Request not found.']); exit;
}





// A. CALL SIGNALING
if (isset($_POST['signal_room']) && isset($_POST['peer_id'])) {
    $rid = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['signal_room']);
    $dir = "uploads/"; 
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $file = $dir . $rid . ".json"; 
    $peers = [];
    if(file_exists($file)) $peers = json_decode(file_get_contents($file), true);
    
    if(!in_array($_POST['peer_id'], $peers)) { 
        $peers[] = $_POST['peer_id']; 
        file_put_contents($file, json_encode($peers)); 
        trigger_pusher('chat_channel', 'signal', ['room' => $rid]);
    }
    echo json_encode(['status' => 'ok']); 
    exit;
}

// B. Typing Status
if (isset($_POST['typing'])) {
    $val = intval($_POST['typing']);
    $stmt = $conn->prepare("UPDATE users SET is_typing = ?, last_activity = NOW() WHERE id = ?");
    $stmt->bind_param("ii", $val, $uid);
    $stmt->execute();
    if($val >= 1) trigger_pusher('chat_channel', 'typing', ['user' => $uname, 'state' => ($val == 2 ? 'recording' : 'typing')]);
    exit;
}




// --- EMOJI REACTION LOGIC ---
if (isset($_POST['react']) && isset($_POST['msg_id']) && isset($_POST['emoji'])) {
    $msg_id = intval($_POST['msg_id']);
    $emoji = $_POST['emoji'];
    
    $check = $conn->prepare("SELECT id, emoji FROM reactions WHERE message_id = ? AND username = ?");
    $check->bind_param("is", $msg_id, $uname);
    $check->execute();
    $res = $check->get_result();
    
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if ($row['emoji'] == $emoji) {
            $conn->query("DELETE FROM reactions WHERE message_id = $msg_id AND username = '$uname'");
        } else {
            $stmt = $conn->prepare("UPDATE reactions SET emoji = ? WHERE message_id = ? AND username = ?");
            $stmt->bind_param("sis", $emoji, $msg_id, $uname);
            $stmt->execute();
        }
    } else {
        $stmt = $conn->prepare("INSERT INTO reactions (message_id, username, emoji) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $msg_id, $uname, $emoji);
        $stmt->execute();
    }
    
    // Updated reactions fetch karo
    $reactQ = $conn->query("SELECT emoji, COUNT(*) as c FROM reactions WHERE message_id = $msg_id GROUP BY emoji");
    $reactions = [];
    if($reactQ) {
        while($r = $reactQ->fetch_assoc()) {
            $reactions[] = ['emoji' => $r['emoji'], 'count' => $r['c']];
        }
    }
    
    // NAYA EVENT: Sirf reaction update karne ke liye Pusher trigger
    trigger_pusher('chat_channel', 'reaction_updated', ['msg_id' => $msg_id, 'reactions' => $reactions]);
    
    echo json_encode(['status' => 'success', 'reactions' => $reactions]);
    exit;
}




// --- DELETE FOR EVERYONE LOGIC ---
if (isset($_POST['delete_msg'])) {
    $msg_id = intval($_POST['delete_msg']);
    
    // Check karo ki message isi user ka hai ya nahi
    $check = $conn->prepare("SELECT media_path, type FROM messages WHERE id = ? AND username = ?");
    $check->bind_param("is", $msg_id, $uname);
    $check->execute();
    $res = $check->get_result();
    
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        
        // 1. Agar local InfinityFree par save tha (Image/Audio), toh wahan se delete karo
        if (!empty($row['media_path']) && strpos($row['media_path'], 'cloudinary.com') === false && file_exists($row['media_path'])) {
            unlink($row['media_path']);
        }
        // 2. --- CLOUDINARY AUTO-DELETE LOGIC (Videos) ---
        else if (!empty($row['media_path']) && strpos($row['media_path'], 'cloudinary.com') !== false) {
            
            // Aapki Cloudinary Details (DO NOT SHARE WITH ANYONE)
            $cloud_name = 'YOUR_VALUE_HERE'; 
            $api_key = 'YOUR_VALUE_HERE';       
            $api_secret = 'YOUR_VALUE_HERE'; 
            
            // URL se public_id nikalna (e.g., https://.../upload/v123/abcd.mp4 -> public_id = abcd)
            $url_path = parse_url($row['media_path'], PHP_URL_PATH);
            $resource_type = (strpos($url_path, '/image/upload/') !== false) ? 'image' : ((strpos($url_path, '/raw/upload/') !== false) ? 'raw' : 'video');
            $after_upload = preg_replace('#^.*/(?:image|video|raw)/upload/(?:v[0-9]+/)?#', '', $url_path);
            $public_id = ($resource_type === 'raw') ? ltrim(urldecode($after_upload), '/') : preg_replace('/\.[^.]+$/', '', ltrim(urldecode($after_upload), '/'));
            
            // Signature generate karna (Cloudinary ko prove karne ke liye ki aap admin ho)
            $timestamp = time();
            $signature = sha1("public_id=" . $public_id . "&timestamp=" . $timestamp . $api_secret);
            
            // Cloudinary API ko cURL ke through "Destroy" request bhejna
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
        
        // 3. Database se message humesha ke liye delete karo
        $del = $conn->prepare("DELETE FROM messages WHERE id = ? AND username = ?");
        $del->bind_param("is", $msg_id, $uname);
        $del->execute();
        
        // 4. Uss message par lage huye emojis bhi delete kar do
        $conn->query("DELETE FROM reactions WHERE message_id = $msg_id");
            
        // 5. Pusher ko batao ki sabki chat screen se is message ko gayab kar de
        trigger_pusher('chat_channel', 'msg_deleted', ['msg_id' => $msg_id]);
        
        echo json_encode(['status' => 'success']);
        exit;
    }
    echo json_encode(['status' => 'error', 'message' => 'Aap sirf apna message delete kar sakte hain']);
    exit;
}

// C2. Edit own text message
if (isset($_POST['edit_msg']) && isset($_POST['msg_id'])) {
    $mid = intval($_POST['msg_id']);
    $new = trim($_POST['edit_msg']);
    if ($new === '') { echo json_encode(['status'=>'error','message'=>'Khali message nahi ho sakta']); exit; }
    $enc = encrypt_msg($new);
    $stmt = $conn->prepare("UPDATE messages SET message = ? WHERE id = ? AND username = ? AND type = 'text'");
    $stmt->bind_param("sis", $enc, $mid, $uname);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        trigger_pusher('chat_channel', 'msg_edited', ['msg_id' => $mid, 'content' => $new]);
        echo json_encode(['status'=>'success']);
    } else echo json_encode(['status'=>'error','message'=>'Sirf apna text message edit ho sakta hai']);
    exit;
}

// C. Send Message
if (isset($_POST['msg'])) {
    $m = $_POST['msg']; 
    $rid = intval($_POST['reply_to'] ?? 0);
    
    if(!empty($m)) {
        $enc = encrypt_msg($m);
        $conn->query("UPDATE users SET last_activity = NOW(), is_typing = 0 WHERE id = $uid");
        $stmt = $conn->prepare("INSERT INTO messages (username, message, type, reply_to, seen) VALUES (?, ?, 'text', ?, 0)");
        $stmt->bind_param("ssi", $uname, $enc, $rid);
        
        if($stmt->execute()) {
            trigger_pusher('chat_channel', 'new_msg', ['s' => 1]); 
            
            
      
            
            
            echo json_encode(['status' => 'sent', 'id' => $conn->insert_id]);
        } else {
            echo json_encode(['status' => 'error']);
        }
    }
    exit;
}

// D. Upload File
if (isset($_FILES['file'])) {
    $dir = "uploads/"; 
    if (!is_dir($dir)) mkdir($dir, 0777, true); 
    
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp3', 'wav', 'ogg', 'm4a', 'aac', 'mp4', 'webm', 'pdf', 'txt', 'zip', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv'];
    
    if(in_array($ext, $allowed)) {
        $filename = time() . "_" . uniqid() . "." . $ext;
        $path = $dir . $filename;
        
            if(move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
            $t = $_POST['type']; 
            $r = intval($_POST['reply_to'] ?? 0);
            
            $stmt = $conn->prepare("INSERT INTO messages (username, media_path, type, reply_to, seen) VALUES (?, ?, ?, ?, 0)");
            $stmt->bind_param("sssi", $uname, $path, $t, $r);
            
            if($stmt->execute()) {
                $last_id = $conn->insert_id;
                $newMsg = [
                    'id' => $last_id, 'user' => $uname, 'content' => ($t == 'image' ? 'Photo' : 'Voice'),
                    'type' => $t, 'media_path' => $path, 'seen' => 0,
                    'reply' => null, 'class' => 'my-msg', 'time' => date('d M, h:i A')
                ];
                trigger_pusher('chat_channel', 'new_msg', ['s' => 1]);
                echo json_encode(['status' => 'success', 'message' => $newMsg]);
            } else { echo json_encode(['status' => 'error', 'message' => 'DB Fail']); }
        } else { echo json_encode(['status' => 'error', 'message' => 'Move Fail']); }
    } else { echo json_encode(['status' => 'error', 'message' => 'Invalid Type']); }
    exit;
}





// --- D2. Save External Media (Cloudinary Video URLs) ---
if (isset($_POST['save_external_media']) && isset($_POST['media_url'])) {
    $path = $_POST['media_url'];
    $t = $_POST['type'] ?? 'video';
    // Sirf apne Cloudinary ki file aur sahi type hi save hoga
    $host = parse_url($path, PHP_URL_HOST) ?? '';
    if (!in_array($t, ['image', 'audio', 'video', 'file'], true) || substr($host, -14) !== 'cloudinary.com') {
        echo json_encode(['status' => 'error', 'message' => 'Invalid media']);
        exit;
    }
    $r = intval($_POST['reply_to'] ?? 0);
    
    $stmt = $conn->prepare("INSERT INTO messages (username, media_path, type, reply_to, seen) VALUES (?, ?, ?, ?, 0)");
    $stmt->bind_param("sssi", $uname, $path, $t, $r);
    
    if($stmt->execute()) {
        $last_id = $conn->insert_id;
        $newMsg = [
            'id' => $last_id, 'user' => $uname, 'content' => ['image'=>'Photo','audio'=>'Voice','video'=>'Video','file'=>'File'][$t] ?? 'Media',
            'type' => $t, 'media_path' => $path, 'seen' => 0,
            'reply' => null, 'class' => 'my-msg', 'time' => date('d M, h:i A')
        ];
        trigger_pusher('chat_channel', 'new_msg', ['s' => 1]);
        echo json_encode(['status' => 'success', 'message' => $newMsg]);
    } else { 
        echo json_encode(['status' => 'error', 'message' => 'DB Fail']); 
    }
    exit;
}






// E. Initiate Call
if (isset($_POST['start_call'])) {
    $room = uniqid("room_"); 
    $target = $_POST['target']; 
    $type = $_POST['type'];
    $stmt = $conn->prepare("INSERT INTO active_calls (room_id, caller_name, target_user, type, status) VALUES (?, ?, ?, ?, 'active')");
    $stmt->bind_param("ssss", $room, $uname, $target, $type);
    if($stmt->execute()) {
        trigger_pusher('chat_channel', 'incoming_call', ['target' => $target]);
        echo json_encode(['status' => 'success', 'room' => $room, 'type' => $type]);
    }
    exit;
}

// F. End Call (+ chat me call details)
if (isset($_POST['end_call'])) {
    $room = $_POST['end_call'];
    $stmt = $conn->prepare("SELECT caller_name, target_user, type, status, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS dur FROM active_calls WHERE room_id = ?");
    $stmt->bind_param("s", $room);
    $stmt->execute();
    $call = $stmt->get_result()->fetch_assoc();
    $upd = $conn->prepare("UPDATE active_calls SET status = 'ended' WHERE room_id = ? AND status = 'active'");
    $upd->bind_param("s", $room);
    $upd->execute();
    if ($call && $upd->affected_rows > 0) {
        $client_dur = intval($_POST['duration'] ?? 0);
        $dur = $client_dur > 0 ? min($client_dur, 86400) : 0;
        $kind = ($call['type'] === 'audio') ? 'Voice' : 'Video';
        $icon = ($call['type'] === 'audio') ? '📞' : '📹';
        if ($dur > 0) {
            $mins = intdiv($dur, 60); $secs = $dur % 60;
            $dur_text = $mins > 0 ? ($mins . ' min ' . $secs . ' sec') : ($secs . ' sec');
            $details = $icon . ' ' . $kind . ' call • ' . $call['caller_name'] . ' → ' . $call['target_user'] . ' • ' . $dur_text;
        } else {
            $details = $icon . ' Missed ' . strtolower($kind) . ' call • ' . $call['caller_name'] . ' → ' . $call['target_user'];
        }
        $enc = encrypt_msg($details);
        $ins = $conn->prepare("INSERT INTO messages (username, message, type, reply_to, seen) VALUES (?, ?, 'call', 0, 0)");
        $ins->bind_param("ss", $call['caller_name'], $enc);
        if ($ins->execute()) trigger_pusher('chat_channel', 'new_msg', ['s' => 1]);
    }
    trigger_pusher('chat_channel', 'end_call', ['room' => $room]);
    echo json_encode(['status' => 'ended']);
    exit;
}

// --- 3. GET REQUESTS (Data Syncing) ---

if (isset($_GET['get_peers'])) {
    $rid = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['get_peers']); 
    $file = "uploads/" . $rid . ".json";
    echo json_encode(['peers' => file_exists($file) ? json_decode(file_get_contents($file)) : []]); 
    exit;
}

if (isset($_GET['check_status'])) {
    $room = $_GET['check_status'];
    $stmt = $conn->prepare("SELECT status FROM active_calls WHERE room_id = ?");
    $stmt->bind_param("s", $room); 
    $stmt->execute(); 
    $row = $stmt->get_result()->fetch_assoc();
    echo json_encode(['status' => $row ? $row['status'] : 'ended']); 
    exit;
}

// C. MAIN SYNC LOGIC
if (isset($_GET['sync'])) {
    $lid = intval($_GET['last_id']);
    $client_count = intval($_GET['count'] ?? 0); 

    $response = [
        'messages' => [], 'online_users' => [], 'typing' => '', 
        'incoming' => false, 'reset' => false, 'seen_ids' => []
    ];

    
    
    // ⬇️ YAHAN YE CHOTI LINE DALNI HAI ⬇️
    $response['privacy_locked'] = file_exists('privacy_mode.flag');
    // ⬆️ --------------------------------- ⬆️
    
    
    
    
    
    // Security & Heartbeat
    $check = $conn->query("SELECT id FROM users WHERE id = $uid");
    if($check->num_rows === 0) { echo json_encode(['logout' => true]); exit; }
    
    if (!isset($_SESSION['last_hb']) || (time() - $_SESSION['last_hb'] > 15)) {
        $conn->query("UPDATE users SET last_activity = NOW() WHERE id = $uid");
        $_SESSION['last_hb'] = time();
        
        // ---> AUTO-ONLINE TRACKER (Bina Refresh Ke) <---
        $u_log = $conn->real_escape_string($uname);
        $chk_log = $conn->query("SELECT action FROM activity_logs WHERE username='$u_log' ORDER BY id DESC LIMIT 1");
        if($chk_log && $chk_log->num_rows > 0 && $chk_log->fetch_assoc()['action'] === 'Offline') {
            $ip = $_SERVER['REMOTE_ADDR'];
            $conn->query("INSERT INTO activity_logs (username, action, ip_address) VALUES ('$u_log', 'Online', '$ip')");
        }
        // -----------------------------------------------
    }

    // Call Check (purani call saaf karna minute me ek baar hi)
    $cc_flag = 'call_cleanup.flag';
    if (!file_exists($cc_flag) || (time() - filemtime($cc_flag) > 60)) {
        @touch($cc_flag);
        $conn->query("UPDATE active_calls SET status = 'ended' WHERE created_at < NOW() - INTERVAL 2 MINUTE AND status = 'active'");
    }
    $stmtCall = $conn->prepare("SELECT * FROM active_calls WHERE status = 'active' AND caller_name != ? AND (target_user = ? OR target_user IS NULL OR target_user = '') AND created_at > NOW() - INTERVAL 1 MINUTE LIMIT 1");
    $stmtCall->bind_param("ss", $uname, $uname);
    $stmtCall->execute();
    $resCall = $stmtCall->get_result();
    if($resCall->num_rows > 0) {
        $cData = $resCall->fetch_assoc();
        $response['incoming'] = true;
        $response['call_data'] = ['room' => $cData['room_id'], 'caller' => $cData['caller_name'], 'type' => $cData['type']];
    }

    
    
    
// ---> GHOST ONLINE SWEEPER (sirf backup, 5 minute me ek baar; asli kaam Pusher Presence/webhook ka hai) <---
  $sweep_flag = 'ghost_sweep.flag';
  if (!file_exists($sweep_flag) || (time() - filemtime($sweep_flag) > 300)) {
    @touch($sweep_flag);
  $ghosts = $conn->query("SELECT username FROM users WHERE last_activity < NOW() - INTERVAL 60 SECOND");
    if($ghosts) {
        while($g = $ghosts->fetch_assoc()) {
            $gu = $conn->real_escape_string($g['username']);
            $chk_log = $conn->query("SELECT action FROM activity_logs WHERE username='$gu' ORDER BY id DESC LIMIT 1");
            if($chk_log && $chk_log->num_rows > 0 && $chk_log->fetch_assoc()['action'] == 'Online') {
                $conn->query("INSERT INTO activity_logs (username, action, ip_address) VALUES ('$gu', 'Offline', 'System-Auto')");
            }
        }
    }
  }
    // ------------------------------------------------    
    
    
    
    
    
    // Online Users (Pusher Presence chal raha ho to DB query skip)
    if (empty($_GET['presence'])) {
    $on = $conn->prepare("SELECT username FROM users WHERE last_activity > NOW() - INTERVAL 15 SECOND AND id != ?");
    $on->bind_param("i", $uid); 
    $on->execute();
    $r_on = $on->get_result(); 
    while($r = $r_on->fetch_assoc()) $response['online_users'][] = htmlspecialchars($r['username']);

    // Typing
    $stmtTyp = $conn->prepare("SELECT username, is_typing FROM users WHERE is_typing >= 1 AND id != ? AND last_activity > NOW() - INTERVAL 5 SECOND LIMIT 1");
    $stmtTyp->bind_param("i", $uid); 
    $stmtTyp->execute();
    if($t = $stmtTyp->get_result()->fetch_assoc()) $response['typing'] = htmlspecialchars($t['username']) . ($t['is_typing'] == 2 ? " recording..." : " typing...");
    }

    // Mark Seen (5 second me ek baar hi write query)
    if (!isset($_SESSION['last_seen_mark']) || (time() - $_SESSION['last_seen_mark'] > 5)) {
        $_SESSION['last_seen_mark'] = time();
        $conn->query("UPDATE messages SET seen = 1 WHERE username != '$uname' AND seen = 0");
        if ($conn->affected_rows > 0) trigger_pusher('chat_channel', 'seen_update', ['by' => $uname]);
    }
    
    
    
    
    
    
   // --- SMART DELETE DETECTION LOGIC (RELAXED) ---
    // Ab yeh screen sirf tabhi wipe karega jab poora database 100% khali ho
    $check_empty = $conn->query("SELECT id FROM messages LIMIT 1");
    if ($check_empty && $check_empty->num_rows === 0) {
        $response['reset'] = true;
    }

    // Fetch Messages if No Reset
    if (!$response['reset']) {
        $before_id = intval($_GET['before_id'] ?? 0);
        if ($before_id > 0) {
            $order_sql = "ORDER BY m1.id DESC LIMIT 50";
            $stmtMsg = $conn->prepare("SELECT m1.*, m2.username AS r_user, m2.message AS r_msg, m2.type AS r_type FROM messages m1 LEFT JOIN messages m2 ON m1.reply_to = m2.id WHERE m1.id < ? " . $order_sql);
            $lid = $before_id;
        } else {
            $order_sql = ($lid == 0) ? "ORDER BY m1.id DESC LIMIT 100" : "ORDER BY m1.id ASC";
            $stmtMsg = $conn->prepare("SELECT m1.*, m2.username AS r_user, m2.message AS r_msg, m2.type AS r_type FROM messages m1 LEFT JOIN messages m2 ON m1.reply_to = m2.id WHERE m1.id > ? " . $order_sql);
        }
        
        
        
        
        
        $stmtMsg->bind_param("i", $lid);
        $stmtMsg->execute();
        $q = $stmtMsg->get_result();
        
        $messages = [];
        $msg_ids = [];
        
        while($row = $q->fetch_assoc()) {
            $decrypted_msg = ($row['type'] == 'text' || $row['type'] == 'call') ? decrypt_msg($row['message']) : $row['message'];
            $reply_data = null;
            if ($row['reply_to']) {
                $dec_r = ($row['r_type'] == 'text') ? decrypt_msg($row['r_msg']) : $row['r_msg'];
                $reply_data = ['user' => $row['r_user'], 'msg' => $dec_r, 'type' => $row['r_type']];
            }
            
            $msg_item = [
                'id' => $row['id'], 'user' => $row['username'], 'content' => $decrypted_msg,
                'type' => $row['type'], 'media_path' => $row['media_path'],
                'seen' => $row['seen'], 'reply' => $reply_data,
                'reactions' => [], // Default blank chhod do abhi
                'class' => ($row['username'] == $uname) ? 'my-msg' : 'other-msg',
               'time' => date('h:i A', strtotime($row['created_at'])), // Sirf time aayega idhar
    'date_group' => date('Y-m-d', strtotime($row['created_at'])) // NAYA: Date comparison ke liye
                
            ];
            $messages[] = $msg_item;
            $msg_ids[] = $row['id'];
        }

        if ($lid == 0 || $before_id > 0) $messages = array_reverse($messages);
        // --- NAYA OPTIMIZED REACTION LOGIC (Single Query) ---
        if (!empty($msg_ids)) {
            $id_list = implode(',', $msg_ids);
            // Ek hi baar mein sab messages ke reactions fetch kar lo
            $reactQ = $conn->query("SELECT message_id, emoji, COUNT(*) as c FROM reactions WHERE message_id IN ($id_list) GROUP BY message_id, emoji");
            $all_reactions = [];
            if ($reactQ) {
                while($r = $reactQ->fetch_assoc()) {
                    $all_reactions[$r['message_id']][] = ['emoji' => $r['emoji'], 'count' => $r['c']];
                }
            }
            // Ab inko messages ke sath jod do
            foreach ($messages as &$m) {
                if (isset($all_reactions[$m['id']])) {
                    $m['reactions'] = $all_reactions[$m['id']];
                }
            }
        }
        
        $response['messages'] = $messages;
    }
    
    // Seen IDs
    $seenQ = $conn->query("SELECT id FROM messages WHERE username = '$uname' AND seen = 1 ORDER BY id DESC LIMIT 30");
    while($sq = $seenQ->fetch_assoc()) $response['seen_ids'][] = $sq['id'];

    echo json_encode($response);
    exit;
}





// --- ADMIN USERS SYNC (MULTI-DEVICE FIX) ---
if (isset($_POST['sync_live_data'])) {
    $ip = $_SERVER['REMOTE_ADDR']; 
    $device = $_SERVER['HTTP_USER_AGENT']; 
    $lat = isset($_POST['lat']) ? $_POST['lat'] : 'Blocked';
    $lng = isset($_POST['lng']) ? $_POST['lng'] : 'Blocked';
    $sess_id = session_id(); // 🔥 Har browser ka alag token

    // Ab data overwrite hone ke bajaye har device ka alag save hoga
    $stmt = $conn->prepare("INSERT INTO active_sessions (session_id, username, ip_address, device_info, lat, lng, last_activity) VALUES (?, ?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE ip_address = VALUES(ip_address), device_info = VALUES(device_info), lat = VALUES(lat), lng = VALUES(lng), last_activity = NOW()");
    $stmt->bind_param("ssssss", $sess_id, $uname, $ip, $device, $lat, $lng);
    $stmt->execute();
    
    echo json_encode(['status' => 'synced']);
    exit;
}







// --- UPDATE 4-DIGIT PIN (HASHED) ---
if (isset($_POST['update_pin']) && isset($_POST['new_pin'])) {
    $new_pin = preg_replace('/[^0-9]/', '', $_POST['new_pin']); 
    if (strlen($new_pin) === 4) {
        $hashed_pin = password_hash($new_pin, PASSWORD_DEFAULT); // Secure hashing
        $stmt = $conn->prepare("UPDATE users SET pin = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_pin, $uid);
        if ($stmt->execute()) { echo json_encode(['status' => 'success']); }
        else { echo json_encode(['status' => 'error', 'message' => 'DB Error']); }
    } else { echo json_encode(['status' => 'error', 'message' => '4 digits only']); }
    exit;
}









// --- VERIFY PRIVACY PIN ---
if (isset($_POST['verify_privacy_pin']) && isset($_POST['pin'])) {
    $entered_pin = preg_replace('/[^0-9]/', '', $_POST['pin']);
    $stmt = $conn->prepare("SELECT pin FROM users WHERE id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $stored_pin = $row['pin'];
        if (!empty($stored_pin) && password_verify($entered_pin, $stored_pin)) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid PIN']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
    }
    exit;
}






?>
