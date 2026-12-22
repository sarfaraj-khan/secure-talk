<?php
require 'db.php';
session_start();

if (!isset($_GET['req'])) { header("Location: login.php"); exit; }
$req_id = intval($_GET['req']);

$stmt = $conn->prepare("SELECT * FROM login_requests WHERE id = ?");
$stmt->bind_param("i", $req_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $username = $row['username'];
    
    // Fetch User and strict PIN check
    $user_stmt = $conn->prepare("SELECT id, is_admin, pin FROM users WHERE username = ?");
    $user_stmt->bind_param("s", $username);
    $user_stmt->execute();
    $user_res = $user_stmt->get_result();
    
    if ($user_res->num_rows > 0) {
        $user_data = $user_res->fetch_assoc();
        
        $pin_matched = false;
        
      // CHECK 1: Hashed PIN verify karne ke liye logic
if (isset($_GET['pin'])) {
    $submitted_pin = $_GET['pin']; // Jo user ne abhi type kiya
    $hashed_pin = $user_data['pin']; // Database se aaya hua hash

    // 🔥 PASSWORD_VERIFY function ka use
    if (password_verify($submitted_pin, $hashed_pin)) {
        $pin_matched = true;
        $_SESSION['security_verified'] = true; // Extra security flag
    } else {
        // Galat PIN hone par wapas bhejo
        header("Location: waiting.php?req=$req_id&error=wrongpin");
        exit;
    }
}

        // CHECK 2: Is it strictly approved OR Pin Matched? (No auto-bypass anymore)
        if ($row['status'] === 'approved' || $pin_matched) {
            
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['username'] = $username;
            $_SESSION['is_admin'] = $user_data['is_admin'];
            
            // 🔥 CRITICAL BUG FIX: Status ko 'used' kar do taaki koi hacker purane link se dobara login na kar paye
            $conn->query("UPDATE login_requests SET status = 'used' WHERE id = $req_id");
            
            // Update Active Sessions to current device
            $sess_id = session_id();
            $ip = $_SERVER['REMOTE_ADDR'];
            $device = $_SERVER['HTTP_USER_AGENT'];
            
            $reg_sess = $conn->prepare("INSERT INTO active_sessions (session_id, username, ip_address, device_info, last_activity) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE ip_address = VALUES(ip_address), device_info = VALUES(device_info), last_activity = NOW()");
            $reg_sess->bind_param("ssss", $sess_id, $username, $ip, $device);
            $reg_sess->execute();

            header("Location: index.php");
            exit;
        }
    }
}

// If they reach here without approval or correct pin, kick to login
header("Location: login.php?error=invalid");
exit;
?>
