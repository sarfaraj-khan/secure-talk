<?php
require 'db.php';
$bg_query = $conn->query("SELECT bg_image FROM settings WHERE id = 1");
$bg = ($bg_query && $bg_query->num_rows > 0) ? $bg_query->fetch_assoc()['bg_image'] : 'default_bg.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <style>
        body {
            margin: 0; height: 100vh; display: flex; justify-content: center; align-items: center;
            background: url('<?php echo $bg; ?>') no-repeat center center fixed; background-size: cover;
            font-family: -apple-system, sans-serif; overflow: hidden;
        }
        .overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(11, 20, 26, 0.7); z-index: 1; }
        .glass-card {
            position: relative; z-index: 2;
            background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px);
            padding: 50px; border-radius: 25px; border: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center; color: white; box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            max-width: 400px; width: 90%;
        }
        h1 { font-size: 80px; margin: 0; color: #00a884; text-shadow: 0 0 20px rgba(0, 168, 132, 0.5); }
        p { font-size: 18px; color: #8696a0; margin: 20px 0; }
        .btn {
            display: inline-block; padding: 12px 30px; background: #00a884; color: white;
            text-decoration: none; border-radius: 30px; font-weight: bold; transition: 0.3s;
        }
        .btn:hover { background: #008f6f; transform: scale(1.05); }
    </style>
</head>
<body>
    <div class="overlay"></div>
    <div class="glass-card">
        <h1>404</h1>
        <p>Oops! The page you're looking for has vanished into thin air.</p>
        <a href="https://secure-talk.42web.io" class="btn">GO BACK HOME</a>
    </div>
</body>
</html>