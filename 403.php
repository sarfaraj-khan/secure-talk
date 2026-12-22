<?php
require 'db.php';
$bg_query = $conn->query("SELECT bg_image FROM settings WHERE id = 1");
$bg = ($bg_query && $bg_query->num_rows > 0) ? $bg_query->fetch_assoc()['bg_image'] : 'bg_live.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Access Denied</title>
    <style>
        body {
            margin: 0; height: 100vh; display: flex; justify-content: center; align-items: center;
            background: url('<?php echo $bg; ?>') no-repeat center center fixed; background-size: cover;
            font-family: -apple-system, sans-serif; overflow: hidden;
        }
        .overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(11, 20, 26, 0.8); z-index: 1; }
        .glass-card {
            position: relative; z-index: 2;
            background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            padding: 50px; border-radius: 25px; border: 1px solid rgba(255, 77, 77, 0.2);
            text-align: center; color: white; box-shadow: 0 25px 50px rgba(0,0,0,0.6);
            max-width: 400px; width: 90%;
        }
        .icon { font-size: 60px; color: #ff4d4d; margin-bottom: 10px; }
        h1 { font-size: 40px; margin: 0; color: #ff4d4d; }
        p { font-size: 16px; color: #8696a0; margin: 20px 0; line-height: 1.5; }
        .btn {
            display: inline-block; padding: 12px 30px; background: rgba(255,255,255,0.1); color: white;
            text-decoration: none; border-radius: 30px; border: 1px solid rgba(255,255,255,0.2);
            transition: 0.3s;
        }
        .btn:hover { background: rgba(255,255,255,0.2); }
    </style>
</head>
<body>
    <div class="overlay"></div>
    <div class="glass-card">
        <div class="icon">🚫</div>
        <h1>403</h1>
        <p>STOP! You don't have permission to access this restricted area.</p>
        <a href="https://secure-talk.42web.io" class="btn">RETURN TO SAFETY</a>
    </div>
</body>
</html>