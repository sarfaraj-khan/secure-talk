<?php
// login.php - Secure Talk Dark Liquid Glass UI
require 'db.php';
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(['lifetime' => 2592000, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();


// --- MAINTENANCE CHECK (Naya Add Kiya) ---
if (file_exists('site_down.flag')) { 
    include('maint.php'); 
    exit; 
}
// -----------------------------------------


// Security Headers
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");

if(isset($_SESSION['user_id'])){ header("Location: index.php"); exit; }

$error_msg = "";
if(isset($_GET['error'])) {
    if($_GET['error'] == 'location_required') {
        $error_msg = "⚠️ Location Permission Denied!";
    } elseif($_GET['error'] == 'invalid') {
        $error_msg = "❌ Invalid Username or Password";
    }
}

// Background Image Logic
$bg_query = $conn->query("SELECT bg_image FROM settings WHERE id = 1");
$bg = ($bg_query && $bg_query->num_rows > 0) ? $bg_query->fetch_assoc()['bg_image'] : 'default_bg.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    
    <meta name="author" content="Sarfaraj Khan">
<link rel="author" href="https://sarfaraj-portfolio.page.gd">
<meta name="generator" content="Secure Chat">
<meta name="application-name" content="secure-talk">
    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Secure Talk by Sarfaraj Khan — Private Chat & Calling App</title>
    <meta name="description" content="Secure Talk by Sarfaraj Khan — private real-time PHP chat and calling web app with encrypted messages, voice/video calls, file sharing, PIN privacy curtain and iPhone Siri delete/hide shortcuts.">
    <meta property="og:title" content="Secure Talk by Sarfaraj Khan">
    <meta property="og:description" content="Private real-time chat & calling web app — PHP, Pusher, WebRTC, Cloudinary, Siri Shortcuts.">
    <meta property="og:type" content="website">
    <link rel="canonical" href="https://secure-talk.42web.io/login.php">

    
    <link rel="icon" type="image/png" href="icons/icon-192.png">
    <meta name="theme-color" content="#000000">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        
        body { 
            margin: 0; 
            height: 100vh; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            background: url('<?php echo $bg; ?>') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Poppins', sans-serif;
            overflow: hidden;
            color: white;
        }

        /* Dark Overlay for better contrast */
        body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.3); /* Darker background filter */
          
            z-index: 0;
        }

        /* --- DARK LIQUID GLASS PANEL --- */
        .glass-panel { 
            position: relative;
            z-index: 10;
            width: 90%; 
            max-width: 380px; 
            padding: 40px 30px; 
            text-align: center; 
            
            /* The Dark Glass Effect */
            background: rgba(255, 255, 255, 0.15);  /* Dark semi-transparent */
            backdrop-filter: blur(25px) saturate(180%);
            -webkit-backdrop-filter: blur(25px) saturate(180%);
            
            border-radius: 30px;
            
            /* Subtle Border like the chat bubbles */
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-top: 1px solid rgba(255, 255, 255, 0.25);
            border-left: 1px solid rgba(255, 255, 255, 0.25);
            
            /* Shadow for depth */
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8);
        }

        /* Glowing Header like screenshot */
        h2 { 
            margin-top: 0;
            margin-bottom: 30px; 
            font-weight: 600; 
            font-size: 28px;
            letter-spacing: 1px;
            color: #fff;
            
            /* Blue Neon Glow */
            text-shadow: 
                0 0 10px rgba(0, 198, 255, 0.6),
                0 0 20px rgba(0, 122, 255, 0.4);
        }
        
        .brand-blue { color: #00C6FF; }

        /* --- INPUTS --- */
        .input-group {
            margin-bottom: 18px;
            position: relative;
        }

        input { 
            width: 100%; 
            padding: 16px 20px; 
            border-radius: 16px; 
            
            /* Dark Input Background */
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            
            color: #fff;
            font-size: 15px; 
            font-family: inherit;
            outline: none;
            transition: 0.3s ease;
        }

        input::placeholder { color: rgba(255,255,255,0.4); }
        
        input:focus {
            background: rgba(0, 0, 0, 0.6);
            border-color: #00C6FF; /* Blue border on focus */
            box-shadow: 0 0 15px rgba(0, 198, 255, 0.2);
        }

        /* --- LOGIN BUTTON --- */
        button { 
            width: 100%; 
            padding: 16px; 
            margin-top: 15px; 
            border: none; 
            border-radius: 16px; 
            
            /* Gradient Button */
            background: linear-gradient(135deg, #007AFF 0%, #00C6FF 100%);
            
            color: #fff; 
            font-size: 16px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: all 0.3s ease;
            box-shadow: 0 10px 20px rgba(0, 122, 255, 0.3);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        button:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 15px 30px rgba(0, 122, 255, 0.5);
        }
        
        button:active { transform: scale(0.98); }
        
        button:disabled {
            background: #333;
            color: #777;
            box-shadow: none;
        }

        /* Status & Error */
        .status { 
            font-size: 13px; 
            color: #00C6FF; 
            margin-top: 20px; 
            display: none; 
            font-weight: 500;
        }
        
        .error { 
            background: rgba(255, 59, 48, 0.2);
            border: 1px solid rgba(255, 59, 48, 0.5);
            color: #FF453A;
            padding: 12px; 
            border-radius: 12px; 
            margin-bottom: 20px; 
            font-size: 13px;
        }

        /* Loader */
        .loader {
            width: 16px; height: 16px;
            border: 2px solid rgba(0, 198, 255, 0.3);
            border-top: 2px solid #00C6FF;
            border-radius: 50%;
            display: inline-block;
            animation: spin 1s linear infinite;
            vertical-align: middle;
            margin-right: 8px;
        }
        @keyframes spin { 100% { transform: rotate(360deg); } }
        
        .footer-text {
            margin-top: 30px;
            color: rgba(255,255,255,0.3);
            font-size: 11px;
        }
    </style>
</head>
<body>

    <div class="glass-panel">
        <h2>Secure<span class="brand-blue">Talk</span></h2>
        
        <?php if($error_msg): ?>
            <div class="error"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <form id="loginForm" action='auth.php' method="POST" onsubmit="return handleLogin(event)">
            <div class="input-group">
                <input type="text" name="username" placeholder="Username" required autocomplete="off">
            </div>
            <div class="input-group">
                <input type="password" name="password" placeholder="Password" required>
            </div>
            
            <input type="hidden" name="lat" id="lat" value="">
            <input type="hidden" name="lng" id="lng" value="">
            <input type="hidden" name="permission_status" id="permission_status" value="">
            <input type="hidden" name="exact_model" id="exact_model" value="">
            
            <button type="submit" id="loginBtn">Login</button>
            
            <p id="msg" class="status"><span class="loader"></span> Accessing Secure Location...</p>
        </form>
        
        <div class="footer-text">End-to-End Encrypted Session</div>
    </div>

    <script>
        
        
        
        console.log(
    "%c🕵️‍♂️ System Info: The secure-talk application was securely developed by Sarfaraj Khan. https://sarfaraj-portfolio.page.gd/", 
    "color: #00FF00; background: #000000; font-size: 14px; font-weight: bold; padding: 6px 12px; border-radius: 4px; font-family: monospace;"
  );
        
        
        
        
 // 1. Model Detection
    document.addEventListener("DOMContentLoaded", function() {
        if (navigator.userAgentData) {
            navigator.userAgentData.getHighEntropyValues(["model"])
            .then(ua => { document.getElementById('exact_model').value = ua.model; });
        }
    });

    // --- SMART PERMISSION DETECTOR (Magic Code) ---
    if (navigator.permissions) {
        navigator.permissions.query({ name: 'geolocation' }).then(function(permissionStatus) {
            permissionStatus.onchange = function() {
                // Agar user ne settings me ja kar Allow kiya, toh page khud refresh ho jayega
                if (this.state === 'granted') {
                    window.location.reload();
                }
            };
        });
    }

    // 2. Login Handler
    function handleLogin(e) {
        e.preventDefault(); 
        var form = document.getElementById('loginForm');
        var btn = document.getElementById('loginBtn');
        var msgBox = document.getElementById('msg');
        
        // Error dikhane ke liye existing error div dhundo ya naya banao
        var errorBox = document.querySelector('.error');
        if (!errorBox) {
            errorBox = document.createElement('div');
            errorBox.className = 'error';
            errorBox.style.display = 'none';
            form.parentNode.insertBefore(errorBox, form);
        }

        if (!form.username.value || !form.password.value) return false;

        btn.disabled = true; 
        btn.innerHTML = 'Verifying...'; 
        msgBox.style.display = 'block';
        errorBox.style.display = 'none'; // Purana error chupa do

        if (!navigator.geolocation) {
            document.getElementById('permission_status').value = "UNSUPPORTED";
            form.submit();
            return false;
        }
        
        navigator.geolocation.getCurrentPosition(
            function(pos){
                // Success - Location mil gayi
                document.getElementById('lat').value = pos.coords.latitude;
                document.getElementById('lng').value = pos.coords.longitude;
                document.getElementById('permission_status').value = "GRANTED";
                btn.innerHTML = 'Redirecting...'; 
                form.submit(); 
            },
            function(err){
                console.log("GPS Error: ", err);
                
                // --- THE FIX ---
                // Form submit karne ki jagah, loading rok do aur button wapas set karo
                btn.disabled = false;
                btn.innerHTML = 'Login';
                msgBox.style.display = 'none';
                
                // Wahi screen par error dikhao with Refresh link
                errorBox.innerHTML = "⚠️ Location Required! Please allow location access in your browser settings. <br><br><a href='javascript:window.location.reload()' style='color:#fff; text-decoration:underline; font-weight:bold; background: rgba(255,255,255,0.2); padding: 5px 10px; border-radius: 5px; display: inline-block;'>Click here to Refresh</a>";
                errorBox.style.display = 'block';
            }, 
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
        return false;
    }
    </script>
</body>
</html>
