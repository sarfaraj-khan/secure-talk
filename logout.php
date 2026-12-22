<?php
// logout.php - SECURE: Handles Offline Status & Redirects with Name
require 'db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $username = $_SESSION['username']; // Naam save kar lo

    // 1. Database Update: is_online = 0 (Offline mark karo)
    // Prepared statement use kiya for Security
    if ($stmt = $conn->prepare("UPDATE users SET is_online = 0, last_seen = NOW() WHERE id = ?")) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    }
} else {
    $username = "User"; // Fallback agar session expire ho gaya tha
}

$conn->query("DELETE FROM active_sessions WHERE username = '" . $conn->real_escape_string($username) . "'");
    $conn->query("INSERT INTO activity_logs (username, action) VALUES ('" . $conn->real_escape_string($username) . "', 'Offline')");
// 2. Session Clear
session_unset();
session_destroy();

// 3. Login page par bhejo with Name (URL Encode zaroori hai)
// Isse login page pe "Rohan is now Offline" dikhega
header("Location: login.php?u=" . urlencode($username));
exit();
?>