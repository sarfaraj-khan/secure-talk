<?php
// Login yaad rahe: browser band karke kholo to phir login na mange (30 din)
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(['lifetime' => 2592000, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

// 1. Agar user logged in nahi hai, toh 403.php par bhej do
if (!isset($_SESSION['user_id'])) {
    header("Location: 403.php");
    exit();
}

// 2. File ka path check karo
$file = $_GET['path'] ?? '';

// 3. --- NAYA LOGIC: CLOUDINARY VIDEOS KE LIYE ---
// InfinityFree par load na pade, isliye redirect use kar rahe hain
$mediaHost = parse_url($file, PHP_URL_HOST) ?? '';
if (substr($mediaHost, -14) === 'cloudinary.com') {
    $target = $file;
    if (isset($_GET['download'])) {
        // File seedha download ho, browser me khule nahi
        $target = str_replace('/upload/', '/upload/fl_attachment/', $target);
    }
    header("Location: " . $target);
    exit();
}

// 4. --- PURANA LOGIC: LOCAL UPLOADS (Images & Audio) KE LIYE ---
if (empty($file) || strpos($file, 'uploads/') !== 0 || strpos($file, '..') !== false || !file_exists($file)) {
    header("Location: 404.php");
    exit();
}

// 5. --- NAYA STREAMING LOGIC (Zero Delay Play) ---
$mime = mime_content_type($file);
$size = filesize($file);
$length = $size;
$start = 0;
$end = $size - 1;

header("Content-Type: $mime");
header("Accept-Ranges: bytes"); // Browser ko batana ki streaming allowed hai

// Agar browser partial data maang raha hai
if (isset($_SERVER['HTTP_RANGE'])) {
    preg_match('/bytes=(\d+)-(\d+)?/', $_SERVER['HTTP_RANGE'], $matches);
    $start = intval($matches[1]);
    $end = isset($matches[2]) ? intval($matches[2]) : $size - 1;
    $length = $end - $start + 1;
    
    header("HTTP/1.1 206 Partial Content"); // Streaming Status Code
    header("Content-Range: bytes $start-$end/$size");
}

header("Content-Length: $length");

// File ko chhote-chhote tukdon (chunks) mein bhejna
$fp = fopen($file, 'rb');
fseek($fp, $start);
$buffer = 8192; // 8KB chunks

while (!feof($fp) && ($pos = ftell($fp)) <= $end) {
    if ($pos + $buffer > $end) {
        $buffer = $end - $pos + 1;
    }
    echo fread($fp, $buffer);
    flush(); // Data turant browser ko bhejo
}
fclose($fp);
exit;
?>