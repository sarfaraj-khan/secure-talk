<?php
// Errors ko screen par mat dikhao, warna Chat API kharab ho jayegi
error_reporting(0); 
ini_set('display_errors', 0);

date_default_timezone_set('Asia/Kolkata');
// --- 2. GLOBAL DATE & TIME VARIABLES ---
// In variables ko aap kisi bhi file mein use kar sakte hain
$current_date = date('d-m-Y');          // Format: 19-01-2026
$current_time = date('h:i A');          // Format: 12:15 PM (AM/PM ke saath)
$full_datetime = date('Y-m-d h:i:s A'); // Format: 2026-01-19 12:15:00 PM


$host = "localhost"; 
$user = "YOUR_DB_USER";
$pass = "YOUR_DB_PASSWORD";
$dbname = "epiz_32557452_secure_talk";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    // Agar error ho toh JSON format mein error bhejo, HTML mat bhejo
    die(json_encode(["error" => "Database Connection Failed"]));
}

$conn->set_charset("utf8mb4");

// MySQL session ka timezone bhi set kar dete hain
$conn->query("SET time_zone = '+05:30'");

?>