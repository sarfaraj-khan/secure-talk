<?php
require 'db.php';
session_start();
if (!isset($_GET['req'])) { header("Location: login.php"); exit; }
$req_id = intval($_GET['req']);

// Background Image Logic (Same as login.php & index.php)
$bg_query = $conn->query("SELECT bg_image FROM settings WHERE id = 1");
$bg = ($bg_query && $bg_query->num_rows > 0) ? $bg_query->fetch_assoc()['bg_image'] : 'default_bg.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Security Verification</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        
        body { 
            /* Dynamically loaded background */
            background: url('<?php echo $bg; ?>') no-repeat center center fixed;
            background-size: cover;
            color: white; 
            font-family: 'Poppins', sans-serif; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            height: 100vh; 
            margin: 0; 
            text-align: center; 
            overflow: hidden; 
        }
        
        /* Dark Overlay to make the text and glass panel readable */
        body::before { 
            content: ''; 
            position: absolute; 
            top: 0; left: 0; right: 0; bottom: 0; 
            background: rgba(0, 0, 0, 0.5); 
            z-index: 0; 
        }

        /* The Premium Dark Glass Effect */
        .glass-box { 
            position: relative; 
            z-index: 10; 
            background: rgba(255, 255, 255, 0.15); 
            backdrop-filter: blur(25px) saturate(180%); 
            -webkit-backdrop-filter: blur(25px) saturate(180%); 
            padding: 40px 30px; 
            border-radius: 30px; 
            border: 1px solid rgba(255, 255, 255, 0.25); 
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            border-left: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8); 
            max-width: 90%; 
            width: 380px; 
        }
        
        .spinner { 
            width: 50px; height: 50px; 
            border: 3px solid rgba(0, 198, 255, 0.1); 
            border-top: 3px solid #00C6FF; 
            border-radius: 50%; 
            animation: spin 1s linear infinite; 
            margin: 0 auto 20px; 
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        
    h2 { 
    margin-top: 0; 
    font-size: 24px; 
    font-weight: 600; 
    letter-spacing: 0.5px; 
    color: #00C6FF; /* Pure Neon Blue */
    text-shadow: 0 0 15px rgba(0, 198, 255, 0.4); 
}
        
        
        
        p {
    color: #b0bec5 !important; /* Soft Cool Grey - Aankhon ke liye aaramdayak */
    font-size: 13px; 
    line-height: 1.6; 
    font-weight: 300;
}
        
        
        
        #timer { 
            color: #ff5252; 
            font-size: 28px; 
            font-weight: 600; 
            margin-top: 10px; 
            text-shadow: 0 0 15px rgba(255, 82, 82, 0.4); 
        }
        
        .pin-input { 
            background: rgba(0,0,0,0.4); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            color: #fff; 
            padding: 14px 15px; 
            border-radius: 16px; 
            width: 140px; 
            text-align: center; 
            font-size: 24px; 
            letter-spacing: 12px; 
            outline: none; 
            transition: 0.3s ease; 
            box-shadow: inset 0 0 10px rgba(0,0,0,0.5); 
            font-family: monospace; 
        }
        
        .pin-input:focus { 
            border-color: #00C6FF; 
            background: rgba(0, 0, 0, 0.6);
            box-shadow: 0 0 15px rgba(0, 198, 255, 0.3); 
        }
        
        .pin-input::placeholder { color: rgba(255,255,255,0.3); letter-spacing: 8px; }
    </style>
</head>
<body>
<div class="glass-box">
    <div class="spinner"></div>
    <h2>Security Verification</h2>
    
    
   <p style="color: #e3f2fd; font-size: 13.5px; line-height: 1.6; font-weight: 400; text-shadow: 0 1px 3px rgba(0,0,0,0.8);">
    An active session is detected on another device.<br>Waiting for the owner to approve.
</p>
    
    <div id="timer">60s</div>
    <p id="msgText" style="margin-top: 5px; font-size: 13px; color: #00C6FF; height: 20px; font-weight: 500;"></p>

    <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
        <p style="color: rgba(255,255,255,0.4); font-size: 11px; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">
            Or verify with 4-Digit PIN
        </p>
        <input type="password" id="pinInput" class="pin-input" maxlength="4" placeholder="••••" autocomplete="off">
        
        <?php if(isset($_GET['error']) && $_GET['error'] == 'wrongpin'): ?>
            <p style="color: #ff5252; font-size: 13px; margin-top: 12px; font-weight: 600; animation: spin 0.3s ease;">❌ Incorrect PIN!</p>
        <?php endif; ?>
    </div>
</div>

<script>
    let reqId = <?php echo $req_id; ?>;
    const pusher = new Pusher('YOUR_PUSHER_KEY', { cluster: 'ap2' });
    const channel = pusher.subscribe('chat_channel');

    // Listen for Owner's Remote Action
    channel.bind('login_resolved', function(data) {
        if (data.request_id == reqId) {
            if (data.status === 'approved') {
                document.getElementById('msgText').innerText = "Access Granted! Redirecting...";
                document.getElementById('msgText').style.color = "#00e676";
                window.location.href = 'set_session.php?req=' + reqId;
            } else {
                alert("Access Denied! The account owner rejected your login.");
                window.location.href = 'login.php?error=invalid';
            }
        }
    });

    // Auto Reject Timer (NO BYPASS)
    let timeLeft = 60;
    let countdown = setInterval(function() {
        timeLeft--;
        document.getElementById('timer').innerText = timeLeft + "s";
        if (timeLeft <= 0) {
            clearInterval(countdown);
            document.getElementById('msgText').innerText = "Timeout reached. Access Denied.";
            document.getElementById('msgText').style.color = "#ff5252";
            
            // Backend me request expire karne bhej do aur login par phek do
            setTimeout(() => { window.location.href = 'login.php?error=timeout'; }, 1500);
        }
    }, 1000);

    // Auto-Submit PIN
    document.getElementById('pinInput').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, ''); 
        if(this.value.length === 4) {
            this.style.borderColor = '#00C6FF'; 
            document.getElementById('msgText').innerText = "Verifying PIN...";
            document.getElementById('msgText').style.color = "#00C6FF";
            
            // Chota sa delay diya hai taaki user ko feel aaye processing ho rahi hai
            setTimeout(() => {
                window.location.href = 'set_session.php?req=' + reqId + '&pin=' + this.value;
            }, 300);
        }
    });
</script>
</body>
</html>