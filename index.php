<?php
// index.php - Secure Talk (Full Source Code)
// Features Included:
// 1. Pusher Hybrid Sync (Battery Efficient)
// 2. Optimistic UI (Instant Message Show)
// 3. Upload Fix (Immediate Image/Audio Display)
// 4. Admin Delete Sync (Auto-Remove Deleted Msgs)
// 5. Full UI (Glassmorphism, Swipe Reply, Animations, Modals)


$ban_file = __DIR__ . '/banned_ips.json'; // __DIR__ lagane se file fast milti hai
if(file_exists($ban_file)) {
    $raw_data = file_get_contents($ban_file);
    
    // FAST CHECK: JSON decode karne se pehle direct text mein IP dhoondho (0.001ms)
    if(strpos($raw_data, $_SERVER['REMOTE_ADDR']) !== false) {
        $banned_ips = json_decode($raw_data, true);
        // Agar exact match ho tabhi block karo
        if(is_array($banned_ips) && in_array($_SERVER['REMOTE_ADDR'], $banned_ips)) {
            die("<div style='background:#0b141a; height:100vh; display:flex; align-items:center; justify-content:center; color:#ff5252; font-family:sans-serif;'><h1><i class='fa fa-ban'></i> Access Denied: Your IP has been banned by Admin.</h1></div>");
        }
    }
}

    
    
    
if (file_exists('site_down.flag')) { 
    include('maint.php'); 
    exit; 
}

require 'db.php';
// Login yaad rahe: browser band karke kholo to phir login na mange (30 din)
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(['lifetime' => 2592000, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate'); // Purana cached page na chale

// 1. Login Check
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

// 2. Instant Database Check (Security)
// Ensures the user wasn't deleted by admin while logged in
$check_user = $conn->query("SELECT id FROM users WHERE id = " . intval($_SESSION['user_id']));
if ($check_user->num_rows === 0) {
    session_destroy();
    header("Location: login.php?err=account_removed");
    exit();
}


// --- ONLINE TRACKER (0.5s delay hataya: page fast khulega, fake offline
//     heartbeat wala auto-online tracker khud theek kar deta hai) ---

$ip_log = $_SERVER['REMOTE_ADDR'];
$uname_log = $conn->real_escape_string($_SESSION['username']);

$check_last = $conn->query("SELECT id, action, TIMESTAMPDIFF(SECOND, timestamp, NOW()) as time_diff FROM activity_logs WHERE username='$uname_log' ORDER BY id DESC LIMIT 1");

if($check_last && $check_last->num_rows > 0) {
    $last_row = $check_last->fetch_assoc();
    $last_action = $last_row['action'];
    $time_diff = (int)$last_row['time_diff'];

    if($last_action === 'Offline' && $time_diff <= 5) {
        // Agar 5 sec ke andar wapas aaya, toh pichla fake offline delete kar do
        $conn->query("DELETE FROM activity_logs WHERE id = " . $last_row['id']);
    } elseif ($last_action !== 'Online') {
        // User sach mein naya online aaya hai
        $conn->query("INSERT INTO activity_logs (username, action, ip_address) VALUES ('$uname_log', 'Online', '$ip_log')");
    }
} else {
    $conn->query("INSERT INTO activity_logs (username, action, ip_address) VALUES ('$uname_log', 'Online', '$ip_log')");
}

// -----------------------------------------------------------

// 3. Fetch Background Settings
$bg_query = $conn->query("SELECT bg_image FROM settings WHERE id = 1");








// 3. Fetch Background Settings
$bg_query = $conn->query("SELECT bg_image FROM settings WHERE id = 1");
$bg = ($bg_query && $bg_query->num_rows > 0) ? $bg_query->fetch_assoc()['bg_image'] : 'default_bg.jpg';
$my_user = $_SESSION['username'];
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
    <title>Secure Talk</title>
    
        
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    

  
    <link rel="icon" type="image/png" href="icons/icon-192.png">
    <link rel="shortcut icon" href="icons/icon-192.png">
    <meta name="theme-color" content="#181818">
    <link rel="manifest" href="manifest.json">
    

    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Secure Talk">
    <link rel="apple-touch-icon" href="icons/icon-192.png">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://www.WebRTC-Experiment.com/RecordRTC.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    
    

    
    
    
    
   <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
<script>
  window.OneSignalDeferred = window.OneSignalDeferred || [];
  OneSignalDeferred.push(async function(OneSignal) {
    await OneSignal.init({
      appId: "c1a8b869-a2da-472a-ab0f-891652da2498", 
      notifyButton: {
        enable: false, // 🔴 Yahan false kar diya, ab koi button nahi dikhega!
      },
      allowLocalhostAsSecureOrigin: true
    });
    
    // Ye line automatically screen ke top se permission pop-up gira degi
  OneSignal.Slidedown.promptPush();
    
    // User ID linking
    let currentUser = "<?php echo $my_user; ?>";
    if(currentUser) {
        await OneSignal.login(currentUser);
    }
  });
</script>
    
    <style>
        /* --- CORE STYLES --- */
        * { 
            box-sizing: border-box; 
            -webkit-tap-highlight-color: transparent; 
        }
        
        html, body { 
            height: 100%; 
            margin: 0; 
            padding: 0; 
            font-family: 'Segoe UI', 'Helvetica Neue', Helvetica, Arial, sans-serif; 
            overflow: hidden; 
            background: #0b141a; 
            position: fixed; 
            width: 100%; 
        }
        

        /* --- FONT FIX (normal system font, colours original) --- */
        html, body { height: 100dvh; font-weight: 400; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; -webkit-font-smoothing: antialiased; }
        .msg { font-weight: 400 !important; }
        #msgInp { font-weight: 400 !important; }

        /* Background Layer */
        .app-bg { 
            position: absolute; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: url('<?php echo $bg; ?>') no-repeat center center; 
            background-size: cover; 
            z-index: 1; 
            pointer-events: none; 
        }
        
        /* Dark Overlay on BG to make text readable */
        .app-bg::after { 
            content: ''; 
            position: absolute; 
            inset: 0; 
            background: rgba(0,0,0,0.6); 
        }

        .app-container { 
            display: flex; 
            flex-direction: column; 
            height: 100%; 
            position: relative; 
            z-index: 2; 
            width: 100%; 
            overflow-x: hidden; 
        }
        
        /* --- GLASSMORPHISM HEADER --- */
        .header { 
    /* 1. Height aur padding mein iOS safe area add karo */
 height: calc(60px + env(safe-area-inset-top, 0px)); 
padding-top: env(safe-area-inset-top, 0px);
    
    /* 2. Puraana 'padding: 0 16px;' hata kar inhe use karo */
    padding-left: 16px;
    padding-right: 16px;
    padding-bottom: 0;

    /* 3. Baaki sab waisa hi rehne do */
    background: rgba(20, 30, 40, 0.4); 
    backdrop-filter: blur(10px); 
    -webkit-backdrop-filter: blur(10px);
    border-bottom: 1px solid rgba(255,255,255,0.1);
    display: flex; 
    align-items: center; 
    justify-content: space-between; 
    color: #2196F3; 
    z-index: 10; 
    flex-shrink: 0; 
    width: 100%; 
}
        
        /* Glowing Text Effect */
        
.header-logo {
    font-family: 'Poppins', sans-serif;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff; 
    letter-spacing: 0.5px;
    
    /* YE HAI CHANGE: White Glow "Secure" ke liye */
    text-shadow: 
        0 0 12px rgba(255, 255, 255, 0.8), 
        0 0 25px rgba(255, 255, 255, 0.4);
}

.header-logo span {
    color: #00C6FF; /* Blue color */
    
    /* Blue Glow "Talk" ke liye */
    text-shadow: 
        0 0 15px rgba(0, 198, 255, 0.9),
        0 0 30px rgba(0, 122, 255, 0.7);
}

        
        
.header-logo span {
    color: #00C6FF; /* "Talk" Blue rahega (Cyan Neon) */
    text-shadow: 
        0 0 15px rgba(0, 198, 255, 0.8),
        0 0 30px rgba(0, 122, 255, 0.6); /* Blue Glow Effect */
}

        
        .header-actions { 
            display: flex; 
            align-items: center; 
            gap: 20px; 
        }
        
        .call-icon { 
            text-decoration: none; 
            font-size: 20px; 
            cursor: pointer; 
            transition: transform 0.2s; 
            position: relative; 
            color: #2196F3; 
        }
        .call-icon:active { 
            transform: scale(0.9); 
        }
        
        
        
        
        /* --- COMFORT MODE (Night Friendly) --- */

body.comfort-mode .app-bg {
    filter: brightness(0.1) grayscale(1) !important; /* Wallpaper almost invisible */
    background-color: #000 !important;
}

/* 2. Header: Glow OFF, Soft Blue Text */
body.comfort-mode .header-logo {
    text-shadow: none !important;
    color: #90caf9 !important; /* Soft Blue */
}
body.comfort-mode .header-logo span {
    text-shadow: none !important;
    color: #4fc3f7 !important; /* Soft Cyan */
}

/* 3. MERI CHAT (Sent) - Deep Navy Blue (No WhatsApp Green) */
body.comfort-mode .my-msg {
    background: #1565C0 !important; /* Professional Deep Blue */
    background: linear-gradient(180deg, #1565C0 0%, #0D47A1 100%) !important;
    color: #e3f2fd !important; /* Light Text */
    border: none !important;
    box-shadow: none !important;
}

/* Tail ka color bhi Blue */
body.comfort-mode .my-msg::after { 
    border-left: 10px solid #0D47A1 !important; /* Match bottom gradient */
}

/* 4. DOOSRE KI CHAT (Received) - Dark Grey (Easy Read) */
body.comfort-mode .other-msg {
    background: #263238 !important; /* Dark Slate Grey */
    color: #cfd8dc !important;
    border: none !important;
    backdrop-filter: none !important; /* Glass effect hata diya */
}        
        
        
        
        
        
        /* Status Bar (Under Header) */
        .status-bar { 
            background: rgba(0,0,0,0.3); 
            backdrop-filter: blur(5px);
            color: #2196F3; 
            font-size: 11px; 
            padding: 6px; 
            text-align: center; 
            border-bottom: 1px solid rgba(255,255,255,0.05); 
            width: 100%; 
        }

        /* Chat Area */
        .chat-box { 
            flex: 1; 
            overflow-y: scroll; 
            -webkit-overflow-scrolling: touch; 
            padding: 15px 12px; 
            display: flex; 
            flex-direction: column; 
            gap: 8px; 
            background: transparent; 
            width: 100%; 
            overflow-x: hidden; 
        }
        
        .msg-container { 
            position: relative; 
            width: 100%; 
            display: flex; 
            flex-direction: column; 
            margin-bottom: 4px; 
            padding-right: 2px; 
        }
        
        /* --- MESSAGE BUBBLES --- */
        .msg { 
            max-width: 80%; 
            padding: 8px 12px; 
            border-radius: 12px; 
            font-size: 14.5px; 
            line-height: 20px; 
            color: #e9edef; 
            position: relative; 
            word-wrap: break-word; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
            transition: transform 0.1s ease-out; 
            will-change: transform; 
        }

        /* SENT MSG - SOLID BLUE */
        .my-msg { 
            align-self: flex-end; 
            background: #2196F3; 
            color: white;
            border-bottom-right-radius: 2px; 
            margin-right: 5px; 
        }
        .my-msg::after { 
            content: ""; 
            position: absolute; 
            bottom: 0; 
            right: -8px; 
            width: 0; 
            height: 0; 
            border-left: 10px solid #2196F3; 
            border-bottom: 10px solid transparent; 
        }

        /* RECEIVED MSG - GLASSMORPHISM */
        .other-msg { 
            align-self: flex-start; 
            background: rgba(255, 255, 255, 0.1); 
            backdrop-filter: blur(9px); 
            -webkit-backdrop-filter: blur(9px);
            border: 1px solid rgba(255, 255, 255, 0.15); 
            border-bottom-left-radius: 2px; 
            margin-left: 5px; 
        }
        
        .msg-user { 
            font-size: 12.5px; 
            font-weight: 600; 
            color: #64b5f6; 
            display: block; 
            margin-bottom: 3px; 
            line-height: 14px; 
        }
        .my-msg .msg-user { display: none; } 
        .other-msg .msg-user { 
            color: #90caf9; 
            text-shadow: 0 1px 2px rgba(0,0,0,0.5); 
        }
        
        .msg-meta { 
            float: right; 
            margin-left: 10px; 
            margin-top: 8px; 
            font-size: 9px; 
            color: rgba(255,255,255,0.7); 
            vertical-align: bottom; 
            display: flex; 
            align-items: center; 
            gap: 3px; 
        }
        
        .tick-icon { font-size: 10px; transition: color 0.3s ease; }
        .tick-sent { color: #bbdefb; }
        .tick-seen { color: #fff; } 
        .tick-wait { color: rgba(255,255,255,0.5); } /* For Optimistic UI */

        
        /* --- PREMIUM IMAGE LOADING SHIMMER --- */
.chat-img { 
    width: 100%; 
    border-radius: 8px; 
    margin-top: 4px; 
    cursor: pointer; 
    display: block; 
    /* Min-height zaroori hai taaki load hone se pehle ek dabba dikhe */
    min-height: 200px; 
    background-color: rgba(255, 255, 255, 0.05);
    object-fit: cover;
    transition: filter 0.3s ease;
}

/* Jab image load ho rahi ho tab ye class kaam karegi */
.chat-img.loading {
    background-image: linear-gradient(
        90deg, 
        rgba(255, 255, 255, 0.05) 0%, 
        rgba(255, 255, 255, 0.15) 50%, 
        rgba(255, 255, 255, 0.05) 100%
    );
    background-size: 200% 100%;
    animation: shimmerLoad 1.5s infinite linear;
    filter: blur(5px); /* Halka sa blur effect premium lagta hai */
}

@keyframes shimmerLoad {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}
        
        audio { width: 220px; height: 36px; margin-top: 5px; filter: invert(0.9) hue-rotate(180deg); }
        
        /* Swipe to Reply */
        .swipe-indicator { 
            position: absolute; left: -40px; top: 50%; transform: translateY(-50%); 
            width: 30px; height: 30px; border-radius: 50%; 
            background: rgba(255,255,255,0.1); backdrop-filter: blur(5px); 
            border: 1px solid rgba(255,255,255,0.2); 
            display: flex; align-items: center; justify-content: center; 
            font-size: 14px; color: #2196F3; opacity: 0; z-index: 0; 
            transition: opacity 0.1s; 
        }
        
        .msg a { color: #90caf9; text-decoration: underline; word-break: break-all; }

        /* Reply Preview */
        .reply-context { 
            background: rgba(0,0,0,0.2); 
            border-left: 4px solid #2196F3; 
            border-radius: 4px; 
            padding: 5px 8px; 
            margin-bottom: 5px; 
            font-size: 12px; 
            display: flex; flex-direction: column; cursor: pointer; 
        }
        .reply-context strong { color: #2196F3; font-size: 11px; margin-bottom: 2px; }
        .my-msg .reply-context strong { color: #80D8FF; }
        
        /* Footer */
        .footer-container { 
            background: #202c33; 
            padding-bottom: env(safe-area-inset-bottom); 
            z-index: 20; 
            min-height: 60px; 
            width: 100%; 
            border-top: 1px solid rgba(255,255,255,0.05); 
        }
        .input-area { padding: 8px; display: flex; align-items: flex-end; gap: 8px; }
        
        #msgInp { 
            flex: 1; 
            background: #2a3942; 
            border: none; 
            padding: 12px 16px; 
            border-radius: 24px; 
            color: white; 
            outline: none; 
            font-size: 15px; 
            max-height: 100px; 
            resize: none; 
            line-height: 20px; 
            width: 100%; 
        }
        
        .btn-icon { 
            width: 44px; height: 44px; 
            background: none; border: none; 
            color: #8696a0; font-size: 20px; 
            display: flex; align-items: center; justify-content: center; 
            border-radius: 50%; transition: background 0.2s; flex-shrink: 0; 
        }
        .btn-icon:active { background: rgba(255,255,255,0.1); }
        
        /* Send Button Blue */
        .send-btn { color: #2196F3 !important; background: rgba(33, 150, 243, 0.15) !important; }

       
     .send-btn.fly i {
    /* Time badha kar 0.7s (700ms) kar diya taaki aaram se dikhe */
    animation: popAndFly 0.7s ease-in-out forwards;
}

@keyframes popAndFly {
    0% { 
        transform: translate(0, 0) scale(1); 
        opacity: 1; 
    }
    30% { 
        /* POP-UP EFFECT: Size 1.5x bada hoga aur thoda sa upar uthega */
        transform: translate(0, -5px) scale(1.5); 
        opacity: 1; 
        color: #4fc3f7; /* Thoda sa bright blue glow bhi aayega */
    }
    60% { 
        /* Udkar gayab hona */
        transform: translate(25px, -25px) scale(0.4); 
        opacity: 0; 
    }
    65% { 
        /* Chupke se wapas peeche aana (taaki kisi ko pata na chale) */
        transform: translate(-20px, 20px) scale(0.4); 
        opacity: 0; 
    }
    100% { 
        /* Wapas normal size mein set ho jana */
        transform: translate(0, 0) scale(1); 
        opacity: 1; 
    }
}
        
       /* --- PREMIUM TAP EFFECT FOR SECONDARY BUTTONS --- */
/* .btn-icon (Camera/Mic) aur .call-icon (Header calls) ke liye */
.btn-icon:not(.send-btn), .call-icon {
    transition: transform 0.15s ease-out, opacity 0.15s ease-out;
}

/* Jab user touch karega (Active state) */
.btn-icon:not(.send-btn):active, .call-icon:active {
    transform: scale(0.85); /* Button halke sa andar dabega */
    opacity: 0.7; /* Color thoda dim hoga real feel ke liye */
}
        
        
        #replyPreviewBox { 
            display: none; background: #1f2c34; padding: 8px 12px; 
            border-left: 4px solid #2196F3; margin: 4px 8px 0 8px; 
            border-radius: 8px; position: relative; 
        }
        .close-reply { 
            position: absolute; right: 8px; top: 8px; 
            color: #8696a0; font-weight: bold; cursor: pointer; padding: 5px; 
        }
        
        /* Scroll Button */
        #scrollBtn { 
            position: absolute; bottom: 95px; right: 15px; width: 40px; height: 40px; 
            background: rgba(33, 150, 243, 0.9); color: white; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; z-index: 100; 
            box-shadow: 0 4px 8px rgba(0,0,0,0.4); cursor: pointer; 
            opacity: 0; pointer-events: none; transition: opacity 0.2s, transform 0.2s; 
        }
        #scrollBtn.show { opacity: 1; pointer-events: auto; transform: translateY(0); }
   
        
        
 /* --- FIXED UPLOAD LOADER FOR IPHONE HOME SCREEN --- */
#uploadLoader { 
    position: fixed; 
    bottom: calc(100px + env(safe-area-inset-bottom, 0px)); /* iPhone safe area ke hisaab se upar shift kar diya */
    left: 50%; 
    transform: translateX(-50%); 
    background: rgba(32, 44, 51, 0.9); 
    backdrop-filter: blur(10px); 
    -webkit-backdrop-filter: blur(10px);
    color: #2196F3; 
    padding: 10px 22px; 
    border-radius: 30px; 
    display: none; 
    z-index: 1000; 
    box-shadow: 0 8px 25px rgba(0,0,0,0.4); 
    font-weight: 500; 
    font-size: 13.5px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    pointer-events: none; 
    align-items: center;
    gap: 10px;
    animation: slideUpLoader 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards;
}

@keyframes slideUpLoader {
    from { transform: translate(-50%, 25px); opacity: 0; }
    to { transform: translate(-50%, 0); opacity: 1; }
}
        
        
        
        
        
        /* --- PREMIUM MIC PULSE EFFECT --- */
.recording { 
    color: #ff5252 !important; 
    background: rgba(255, 82, 82, 0.15) !important; /* Halka red background */
    animation: pulseRecord 1.5s infinite; 
}

@keyframes pulseRecord { 
    0% { 
        transform: scale(1); 
        box-shadow: 0 0 0 0 rgba(255, 82, 82, 0.4); 
    } 
    70% { 
        transform: scale(1.15); /* Thoda bada hoga */
        box-shadow: 0 0 0 12px rgba(255, 82, 82, 0); /* Bahar ki taraf glow fade hoga */
    } 
    100% { 
        transform: scale(1); 
        box-shadow: 0 0 0 0 rgba(255, 82, 82, 0); 
    } 
}

        /* Call Popup */
        #callModal { 
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.85); z-index: 2000; flex-direction: column; 
            align-items: center; justify-content: center; backdrop-filter: blur(8px); 
        }
        .call-card { 
            background: rgba(31, 44, 52, 0.9); padding: 30px; border-radius: 20px; 
            text-align: center; width: 80%; max-width: 300px; 
            border: 1px solid rgba(255,255,255,0.1); animation: popUp 0.3s ease; 
        }
        .caller-img { 
            width: 80px; height: 80px; background: #2196F3; border-radius: 50%; 
            margin: 0 auto 15px; display: flex; align-items: center; 
            justify-content: center; font-size: 30px; color: white; 
            box-shadow: 0 0 20px rgba(33, 150, 243, 0.4); 
        }
        .call-actions { display: flex; gap: 20px; justify-content: center; margin-top: 25px; }
        .btn-action { 
            width: 50px; height: 50px; border-radius: 50%; border: none; 
            font-size: 20px; color: white; cursor: pointer; display: flex; 
            align-items: center; justify-content: center; 
        }
        .btn-accept { background: #00e676; box-shadow: 0 0 15px rgba(0, 230, 118, 0.4); }
        .btn-reject { background: #f44336; }
        @keyframes popUp { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        #callPickerModal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.75); z-index:2100; align-items:center; justify-content:center; backdrop-filter:blur(8px); }
        .call-picker-card { background:linear-gradient(135deg,rgba(24,34,44,0.95),rgba(10,17,24,0.95)); border:1px solid rgba(255,255,255,0.18); border-radius:22px; width:86%; max-width:340px; max-height:75vh; overflow-y:auto; padding:20px; box-shadow:0 16px 40px rgba(0,0,0,0.45); animation:popUp 0.25s ease; }
        .call-picker-row { display:flex; align-items:center; gap:12px; padding:12px 10px; border-radius:14px; cursor:pointer; color:#fff; }
        .call-picker-row:hover, .call-picker-row:active { background:rgba(255,255,255,0.08); }
        .call-picker-avatar { width:44px; height:44px; border-radius:50%; background:linear-gradient(135deg,#4a90e2,#2563eb); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:17px; color:#fff; position:relative; flex-shrink:0; }
        .call-picker-dot { position:absolute; bottom:1px; right:1px; width:11px; height:11px; border-radius:50%; background:#2ee06f; border:2px solid #101a22; }

        /* --- OPTIMIZED SAFARI VANISH (For 2GB RAM) --- */
.safari-vanish { 
    pointer-events: none; 
    /* GPU ko batao ki ye properties badalane wali hain */
    will-change: transform, opacity; 
    /* 3D Transform use karo taaki GPU active ho jaye */
    transform: translate3d(0, 0, 0); 
    transform-origin: center bottom; 
    animation: simpleSuck 0.9s cubic-bezier(.55,-0.2,.7,.2) forwards; 
}

@keyframes simpleSuck { 
    0% { 
        opacity: 1; 
        transform: scale(1) translate3d(0, 0, 0); 
    } 
    20% { 
        /* Thoda sa upar uthao */
        transform: scale(0.98) translate3d(0, -5px, 0); 
    } 
    100% { 
        opacity: 0; 
        /* Blur hata diya - Ye sabse zyada RAM khata hai */
        /* Grayscale hata diya - Ye bhi heavy hai */
        transform: scale(0.1) translate3d(0, 90px, 0) rotate(4deg); 
    } 
}
        

        
        
/* --- EMOJI REACTION STYLES (UPDATED) --- */
        .reaction-box { 
            position: absolute; bottom: -12px; right: 10px; 
            background: rgba(30, 40, 50, 0.9); backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; 
            padding: 2px 6px; font-size: 12px; display: flex; gap: 4px; z-index: 2;
            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
        }
        .my-msg .reaction-box { left: 10px; right: auto; background: rgba(13, 71, 161, 0.9); border: 1px solid rgba(255,255,255,0.2); }
        
        .react-picker { 
    display: none; position: absolute; bottom: calc(100% + 8px); top: auto; 
    background: rgba(20, 30, 40, 0.95); backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.15); padding: 6px 12px; 
    border-radius: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.5); 
    z-index: 999; gap: 6px; font-size: 19px; white-space: nowrap; width: max-content; max-width: 92vw; flex-wrap: wrap; justify-content: center;
    align-items: center; /* Ye line sabko vertically perfect center karegi */
}
        .my-msg .react-picker { right: 0; left: auto; } /* Sent messages ke liye right align */
        .other-msg .react-picker { left: 0; right: auto; } /* Received messages ke liye left align */
        
        .react-picker span { cursor: pointer; transition: transform 0.2s; user-select: none; }
        .react-picker span:hover { transform: scale(1.3); }
        .msg { cursor: pointer; }        
        
        
        
/* --- PREMIUM TYPING INDICATOR (WHATSAPP/IG STYLE) --- */
.typing-bubble-wrapper {
    display: flex; align-items: flex-start; margin-bottom: 8px;
    animation: popIn 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards;
}
.typing-bubble {
    background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(9px); -webkit-backdrop-filter: blur(9px);
    border: 1px solid rgba(255, 255, 255, 0.15); padding: 10px 14px;
    border-radius: 18px; border-bottom-left-radius: 4px; 
    display: flex; align-items: center; gap: 4px; margin-left: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
body.comfort-mode .typing-bubble { background: #263238 !important; backdrop-filter: none; }
.typing-username { font-size: 11px; color: #90caf9; margin-right: 6px; font-weight: 600; }
.typing-dot { width: 6px; height: 6px; background: #e9edef; border-radius: 50%; animation: typingBounce 1.4s infinite ease-in-out both; opacity: 0.7; }
.typing-dot:nth-child(1) { animation-delay: -0.32s; }
.typing-dot:nth-child(2) { animation-delay: -0.16s; }

@keyframes typingBounce { 0%, 80%, 100% { transform: scale(0); opacity: 0.3; } 40% { transform: scale(1); opacity: 1; } }
@keyframes popIn { 0% { opacity: 0; transform: translateY(10px) scale(0.9); } 100% { opacity: 1; transform: translateY(0) scale(1); } }        
        
        
        
        
        
        
        
        
        /* --- 100% FIXED MULTI-SELECT UI (GLASSMORPHISM + LAG-FREE) --- */
.action-bar {
    display: none; /* Tumhara default hide logic intact hai */
    
    /* 1. GLASSMORPHISM EFFECT */
    background: rgba(30, 40, 50, 0.6); /* Transparent kiya taaki blur piche se dikhe */
    backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
    
    padding: 15px 20px; padding-bottom: calc(15px + env(safe-area-inset-bottom, 0px));
    justify-content: space-between; align-items: center;
    border-top: 1px solid rgba(255,255,255,0.1);
    width: 100%; flex-shrink: 0;
    
    /* 2. LAG-FREE GPU ANIMATION */
    will-change: transform, opacity;
    animation: slideUp 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards;
}

@keyframes slideUp { 
    /* 3D transform se phone lag nahi karega */
    from { transform: translate3d(0, 30px, 0); opacity: 0; } 
    to { transform: translate3d(0, 0, 0); opacity: 1; } 
}

/* Magic Swap: Jab mode ON ho, toh Action bar dikhao aur Footer chhupao */
body.multi-select-active .action-bar { display: flex; }
body.multi-select-active .footer-container { display: none !important; }

/* Checkbox Fixes */
body.multi-select-active .msg-container { 
    padding-left: 45px; 
    transition: padding-left 0.2s ease-out; /* Smooth transition */
    cursor: pointer; 
    will-change: padding-left;
}
.msg-checkbox {
    position: absolute; left: 12px; top: 50%; 
    
    /* 3D transform for smooth scale */
    transform: translate3d(0, -50%, 0) scale(0);
    width: 22px; height: 22px; border: 2px solid rgba(255,255,255,0.4); border-radius: 50%;
    transition: transform 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28), background 0.2s;
    display: flex; align-items: center; justify-content: center; 
    pointer-events: none; /* Taki tap seedha msg-container pe jaye */
    will-change: transform, background-color;
}

/* Ye line checkbox ko show karegi jab select mode on ho */
body.multi-select-active .msg-checkbox { transform: translate3d(0, -50%, 0) scale(1); }

.msg-checkbox.checked { background: #ff5252; border-color: #ff5252; box-shadow: 0 0 10px rgba(255,82,82,0.4); }
        
        

.msg-checkbox.checked::after { content: '\f00c'; font-family: 'Font Awesome 6 Free'; font-weight: 900; color: white; font-size: 11px; }
        
        
        
/* Buttons */
.selected-count { color: #fff; font-weight: 600; font-size: 15px; }
.btn-premium { 
    border: none; padding: 8px 16px; border-radius: 20px; font-weight: 600; 
    cursor: pointer; font-size: 13px; display: flex; gap: 6px; align-items: center; 
    transition: transform 0.15s; /* Smooth button press */
}
.btn-premium:active { transform: scale(0.9); }
.delete-btn { background: linear-gradient(135deg, #ff5252, #d50000); color: white; }
.cancel-btn { background: rgba(255,255,255,0.1); color: #cfd8dc; border: 1px solid rgba(255,255,255,0.2); }  
        
   
        

        /* --- WHATSAPP STYLE DATE DIVIDER --- */
.date-divider {
    display: flex;
    justify-content: center;
    margin: 18px 0 12px 0;
    width: 100%;
    clear: both;
}

.date-divider span {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(9px);
    -webkit-backdrop-filter: blur(9px);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #cfd8dc;
    font-size: 11.5px;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 12px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    letter-spacing: 0.5px;
}
        
        
        
        
        
        
/* --- WHATSAPP STYLE ATTACHMENT MENU (TRUE CLEAR GLASS) --- */
.attach-menu {
    display: none;
    position: absolute;
    bottom: 75px;
    left: 12px;
    
    /* YAHAN HAI MAIN FIX: Pure transparent white (Jaise tumhari chats hain) */
    background: rgba(255, 255, 255, 0.1); 
    
    /* Smooth Blur Effect */
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    
    border: 1px solid rgba(255, 255, 255, 0.15); 
    border-radius: 18px; 
    padding: 12px 10px;
    z-index: 9999;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.25); /* Shadow bhi thodi soft kar di */
    
    animation: popUp 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28) forwards;
}
        
.attach-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 10px 15px;
    color: #e9edef;
    cursor: pointer;
    border-radius: 14px;
    font-weight: 600;
    font-size: 14.5px;
    transition: background 0.2s, transform 0.15s ease-out;
}

.attach-item:active { 
    transform: scale(0.92); /* Press karne par feel aayega */
}

.attach-item:hover { 
    background: rgba(255, 255, 255, 0.15); /* Hover/Touch par halka white hoga */
}

.attach-icon {
    width: 46px; height: 46px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center; font-size: 18px; color: white;
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
}

/* Icons ko thoda aur vibrant banaya */
.icon-img { background: linear-gradient(135deg, #b038df, #7b1fa2); } 
.icon-aud { background: linear-gradient(135deg, #ff9800, #e65100); }        

        
        
        
        
        
        
 /* --- PREMIUM HEADER MENU STYLES --- */
.premium-menu-item {
    padding: 14px 15px;
    color: #e9edef;
    font-size: 14.5px;
    cursor: pointer;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    display: flex;
    align-items: center;
    gap: 14px;
    font-weight: 500;
    transition: background 0.2s ease, padding-left 0.2s ease; /* Smooth animation */
}

/* Touch ya Hover karne par thoda aage slide hoga */
.premium-menu-item:hover, .premium-menu-item:active {
    background: rgba(255, 255, 255, 0.08);
    padding-left: 22px; 
}

/* Icons ko exactly Video call button wala color aur glow */
.premium-menu-item i {
    color: #2196F3; 
    width: 20px;
    font-size: 16px;
    text-shadow: 0 0 8px rgba(33, 150, 243, 0.4); 
}

/* Logout button ko hamesha Red rakhna standard hota hai */
.premium-menu-item.logout-btn { 
    color: #ff5252; 
    font-weight: 600; 
    border-bottom: none; 
}
.premium-menu-item.logout-btn i { 
    color: #ff5252; 
    text-shadow: 0 0 8px rgba(255, 82, 82, 0.4); 
}
.premium-menu-item.logout-btn:hover, .premium-menu-item.logout-btn:active { 
    background: rgba(255, 82, 82, 0.1); 
}       
        
        
        
        
    </style>
</head>
<body>

<div class="app-bg"></div>
    
    
<div id="globalEmojiPicker" style="display: none; position: fixed; bottom: 0; left: 0; width: 100%; height: 350px; z-index: 9999; background: #1a2228; border-top-left-radius: 15px; border-top-right-radius: 15px; box-shadow: 0 -5px 20px rgba(0,0,0,0.6);">
    <div style="text-align: right; padding: 8px 15px; background: #1a2228; border-top-left-radius: 15px; border-top-right-radius: 15px; border-bottom: 1px solid rgba(255,255,255,0.05);">
        <span onclick="document.getElementById('globalEmojiPicker').style.display='none'" style="color: #ff5252; font-size: 15px; cursor: pointer; font-weight: bold;"><i class="fa fa-times"></i> Close</span>
    </div>
    <emoji-picker class="dark" style="width: 100%; height: calc(100% - 38px); --background: #1a2228;"></emoji-picker>
</div>
    
    
<div id="uploadLoader"><i class="fa fa-spinner fa-spin"></i> Processing...</div>

<div id="callModal">
    <div class="call-card">
        <div class="caller-img"><i class="fa fa-user"></i></div>
        <h3 style="color:white; margin:0 0 5px 0" id="callerName">Unknown</h3>
        <p style="color:#8696a0; margin:0; font-size:13px;" id="callTypeLabel">Incoming Video Call...</p>
        <div class="call-actions">
            <button class="btn-action btn-reject" onclick="rejectCall()"><i class="fa fa-times"></i></button>
            <button class="btn-action btn-accept" onclick="acceptCall()"><i class="fa fa-phone"></i></button>
        </div>
    </div>
    <audio id="ringtone" loop src="https://upload.wikimedia.org/wikipedia/commons/e/e8/Swing_Jazz_Drum.ogg"></audio>
</div>

<div id="callPickerModal" onclick="if(event.target===this) closeCallPicker()">
    <div class="call-picker-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
            <h3 style="color:#fff;margin:0;font-size:17px;" id="callPickerTitle">Kisko call karna hai?</h3>
            <span onclick="closeCallPicker()" style="color:rgba(255,255,255,0.7);cursor:pointer;font-size:18px;padding:4px 8px;"><i class="fa fa-times"></i></span>
        </div>
        <div id="callPickerList"></div>
    </div>
</div>

    
    
    
<div id="loginAlertModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 2500; flex-direction: column; align-items: center; justify-content: center; backdrop-filter: blur(8px);">
    <div class="call-card" id="alertCard" style="border: 1px solid rgba(255, 82, 82, 0.4); box-shadow: 0 0 30px rgba(255, 82, 82, 0.2); max-width: 320px;">
        <div class="caller-img" id="alertIcon" style="background: #ff5252; box-shadow: 0 0 20px rgba(255, 82, 82, 0.4);"><i class="fa fa-shield-alt"></i></div>
        <h3 style="color:white; margin:0 0 5px 0" id="alertTitle">Security Alert!</h3>
        <p id="alertSubText" style="color:#ff5252; margin:0 0 10px 0; font-size:14px; font-weight:bold;">
            Login attempt for: <span id="alertTargetUser" style="color:#fff; text-decoration:underline;"></span>
        </p>
        <div style="background: rgba(0,0,0,0.4); padding: 10px; border-radius: 10px; text-align: left; font-size: 12px; color: #cfd8dc;">
            <strong>Device:</strong> <span id="alertDevice">Unknown Device</span><br>
            <strong>Location:</strong> <span id="alertLocation">Checking...</span>
        </div>
        <input type="hidden" id="pendingLoginId" value="">

        <div class="call-actions" id="ownerActions" style="display: none;">
            <button class="btn-action btn-reject" onclick="resolveLogin('rejected')" title="Discard"><i class="fa fa-ban"></i></button>
            <button class="btn-action btn-accept" onclick="resolveLogin('approved')" title="Approve"><i class="fa fa-check"></i></button>
        </div>

        <div class="call-actions" id="otherUserActions" style="display: none; justify-content: center; margin-top: 20px;">
            <button style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white; padding: 8px 25px; border-radius: 20px; cursor: pointer;" onclick="$('#loginAlertModal').hide()">Got it</button>
        </div>
    </div>
    <audio id="alertSound" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3"></audio>
</div>
    
    
    
<div class="app-container">
    <div class="header">
    <div class="header-logo" onclick="toggleComfortMode()" style="cursor: pointer;" title="Toggle Dark Mode">
        Secure<span>Talk</span>
    </div>
    
        
        
        
        
        
        
        
<div class="header-actions">
    <span class="call-icon" onclick="toggleChatSearch()" title="Search" style="font-size: 18px;">
        <i class="fa fa-magnifying-glass"></i>
    </span>
    <span class="call-icon" onclick="initiateCall('audio')" title="Audio Call" style="font-size: 18px;">
        <i class="fa fa-phone"></i>
    </span>
    <span class="call-icon" onclick="initiateCall('video')" title="Video Call" style="font-size: 18px;">
        <i class="fa fa-video"></i>
    </span>
    
    <div style="position: relative; display: inline-block;">
        <span class="call-icon" onclick="toggleHeaderMenu(event)" title="Menu" style="font-size: 20px; padding: 0 5px;">
            <i class="fa fa-ellipsis-vertical"></i>
        </span>
        
        
        
        
<div id="headerMenu" class="header-menu" style="display:none; position:fixed; 
    top: calc(env(safe-area-inset-top, 0px) + 60px); 
    right: 12px; 
    width: 200px; 
    z-index: 9999;
    
    /* OPTIMIZED FAST GLASSMORPHISM */
    background: rgba(18, 24, 30, 0.92); /* Background thoda dark kiya */
    backdrop-filter: blur(8px); /* 25px se hata kar 8px kiya (90% lag khatam) */
    -webkit-backdrop-filter: blur(8px);
    
    border: 1px solid rgba(33, 150, 243, 0.15); 
    border-radius: 16px; 
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.4); /* Heavy shadow hatayi */
    overflow: hidden;
    will-change: transform, opacity; /* GPU acceleration ON */
    ">
    
    <div class="premium-menu-item" onclick="toggleSelectMode(); closeHeaderMenu();">
        <i class="fa-regular fa-circle-check"></i> 
        <span>Select Messages</span>
    </div>
    
    <div class="premium-menu-item" onclick="openPinModal(); closeHeaderMenu();">
        <i class="fa fa-key"></i> 
        <span>Update PIN</span>
    </div>
    
    <div class="premium-menu-item" onclick="window.open('logs.php', '_blank'); closeHeaderMenu();">
        <i class="fa fa-list-alt"></i> 
        <span>Activity Logs</span>
    </div>
    
    <div class="premium-menu-item logout-btn" onclick="window.location.href='logout.php'">
        <i class="fa fa-power-off"></i> 
        <span>Logout</span>
    </div>
</div>

        
        
    </div>
    </div>
        
        
        
        
        
</div>
    
    
    
    <div id="chatSearchBar" style="display:none;position:fixed;top:calc(env(safe-area-inset-top,0px) + 98px);left:12px;right:12px;z-index:9998;background:rgba(18,24,30,0.95);backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,0.12);border-radius:16px;padding:10px 12px;align-items:center;gap:10px;box-shadow:0 8px 24px rgba(0,0,0,0.4);">
        <i class="fa fa-magnifying-glass" style="color:#7fd4ff;"></i>
        <input id="chatSearchInp" type="text" placeholder="Message search karo…" style="flex:1;background:transparent;border:none;outline:none;color:#fff;font-size:15px;" oninput="runChatSearch()">
        <span id="chatSearchCount" style="color:#a8c7dd;font-size:12px;min-width:44px;text-align:center;"></span>
        <span onclick="stepChatSearch(-1)" style="color:#fff;cursor:pointer;padding:4px;"><i class="fa fa-chevron-up"></i></span>
        <span onclick="stepChatSearch(1)" style="color:#fff;cursor:pointer;padding:4px;"><i class="fa fa-chevron-down"></i></span>
        <span onclick="toggleChatSearch()" style="color:#ff8a80;cursor:pointer;padding:4px;"><i class="fa fa-xmark"></i></span>
    </div>
    <div class="status-bar" id="onlineStatus">Connecting...</div>
    
   <div class="chat-box" id="chatBox"></div>
    
    <div id="scrollBtn" onclick="scrollToBottom()"><i class="fa fa-angle-down"></i></div>
   
    
    
    
    
    
    
    
    
    
    
<div id="actionBar" class="action-bar">
        <span class="selected-count" id="selCount">0 Selected</span>
        <div style="display: flex; gap: 12px;">
            <button class="btn-premium cancel-btn" onclick="cancelSelection()">Cancel</button>
            <button class="btn-premium delete-btn" onclick="bulkDelete()">
                <i class="fa fa-trash"></i> Delete
            </button>
        </div>
    </div>

    <div class="footer-container" style="position: relative;">
        <div id="replyPreviewBox">         
            <div id="replyToUser" style="color:#2196F3; font-size:12px; font-weight: 600;"></div>
            <div id="replyToText" style="color:#cfd8dc; font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-top:2px;"></div>
            <div class="close-reply" onclick="cancelReply()"><i class="fa fa-times"></i></div>
        </div>
        
        
        
        
        
        
        
        
        
       <div id="attachMenu" class="attach-menu">
            <div class="attach-item" onclick="$('#fileInp').click(); toggleAttachMenu();">
                <div class="attach-icon icon-img"><i class="fa fa-image"></i></div>
                <span>Image / Camera</span>
            </div>
            <div class="attach-item" onclick="$('#audioInp').click(); toggleAttachMenu();">
                <div class="attach-icon icon-aud"><i class="fa fa-music"></i></div>
                <span>Audio File</span>
            </div>
            <div class="attach-item" onclick="$('#videoInp').click(); toggleAttachMenu();">
                <div class="attach-icon" style="background: linear-gradient(135deg, #f44336, #e53935);"><i class="fa fa-video"></i></div>
                <span>Video File</span>
            </div>
            <div class="attach-item" onclick="$('#docInp').click(); toggleAttachMenu();">
                <div class="attach-icon" style="background: linear-gradient(135deg, #7b1fa2, #512da8);"><i class="fa fa-file-arrow-up"></i></div>
                <span>File</span>
            </div>
        </div>
        
        <div class="input-area">
            <button class="btn-icon" onclick="toggleAttachMenu()"><i class="fa-solid fa-arrow-up-from-bracket"></i></button>
            
            <input type="file" id="fileInp" hidden accept="image/*" name="file">
            <input type="file" id="audioInp" hidden accept="audio/*" name="audioFile">
            <input type="file" id="videoInp" hidden accept="video/mp4,video/webm" name="videoFile">
            <input type="file" id="docInp" hidden accept=".pdf,.txt,.zip,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv" name="docFile">
            
            <textarea id="msgInp" placeholder="Message" rows="1"></textarea>
            <button class="btn-icon" id="micBtn" onclick="toggleMic()"><i class="fa fa-microphone"></i></button>
            <button class="btn-icon send-btn" onclick="send()"><i class="fa fa-paper-plane"></i></button>
        </div>
        
        
        
    </div>
    </div>
    
    
    
    
    <div id="pinModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.4); z-index: 3000; align-items: center; justify-content: center; backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);">
    <div class="glass-box" style="padding: 30px; width: 320px; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 25px; text-align: center; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5);">
        <h3 style="color: #fff; margin-top: 0; text-shadow: 0 2px 4px rgba(0,0,0,0.3);">Update Security PIN</h3>
        
        <input type="password" id="newPinInput" maxlength="4" placeholder="••••" style="font-size: 28px; width: 150px; text-align: center; margin: 25px auto; padding: 12px; border-radius: 15px; border: 1px solid rgba(0, 198, 255, 0.5); background: rgba(0, 0, 0, 0.3); color: #00e676; letter-spacing: 12px; outline: none; display: block; box-shadow: inset 0 0 10px rgba(0,0,0,0.5);">
        
        <div style="display: flex; gap: 15px; justify-content: center;">
            <button onclick="$('#pinModal').hide()" style="padding: 12px 25px; background: rgba(255, 82, 82, 0.2); color: #ff5252; border: 1px solid rgba(255, 82, 82, 0.5); border-radius: 12px; cursor: pointer; font-weight: 600; backdrop-filter: blur(5px);">Cancel</button>
            <button onclick="saveNewPin()" style="padding: 12px 25px; background: rgba(0, 198, 255, 0.2); color: #00C6FF; border: 1px solid rgba(0, 198, 255, 0.5); border-radius: 12px; cursor: pointer; font-weight: 600; backdrop-filter: blur(5px);">Save PIN</button>
        </div>
    </div>
</div>
    
    
    

<script>
    
  // --- PWA SERVICE WORKER (static cache only, koi polling nahi) ---
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('OneSignalSDKWorker.js').catch(function(){});
}

    // --- 1. GLOBAL VARIABLES ---
    let lastId = 0, isSending = false, isRecording = false, replyToId = 0, recorder;
    let incomingRoom = null, incomingType = 'video';
    let onlineUsersList = [];
    let isWiping = false; 
    let isPageVisible = true; 
    let pollingTimeout;
    let typingTimer; 
    let myUser = "<?php echo $my_user; ?>";
    
    let lastRenderedDate = "";
    
    // TAB CLOSE TRACKER (BEACON API)
    window.addEventListener("beforeunload", function() {
        let fd = new FormData();
        fd.append('mark_offline_beacon', '1');
        navigator.sendBeacon('api.php', fd);
    });
    
    
    // --- SMART SYNC VARIABLES ---
    let pusherActive = false;
    let basePollTime = 3000; // Default fast poll
    let localMsgCount = 0;   // To detect deletions

    // jQuery Anti-cache
    $.ajaxSetup({ cache: false });

    // --- 2. PUSHER SETUP ---
    Pusher.logToConsole = false; 
    const pusher = new Pusher('YOUR_VALUE_HERE', { cluster: 'ap2', authEndpoint: 'api.php?pusher_auth=1' });
    const channel = pusher.subscribe('chat_channel');

    // Hybrid Connection Logic
    pusher.connection.bind('connected', function() {
        console.log("Pusher Connected: Battery Saver Mode ON");
        pusherActive = true;
        basePollTime = 25000; // Slow poll (25s) when connected
        clearTimeout(pollingTimeout);
        load(true); 
    });

    pusher.connection.bind('unavailable', function() {
        console.log("Pusher Lost: Fast Polling ON");
        pusherActive = false;
        basePollTime = 3000; // Fast poll (3s) backup
        clearTimeout(pollingTimeout);
        load(); 
    });


    // --- PUSHER PRESENCE: online status instant (polling ka wait nahi) ---
    let presenceActive = false;
    let presenceUsers = new Set();
    function renderOnlineStatus() {
        onlineUsersList = Array.from(presenceUsers).filter(u => u !== myUser);
        $("#onlineStatus").text("Online: " + (onlineUsersList.join(", ") || "Only You"));
    }
    const presenceChannel = pusher.subscribe('presence-chat');
    presenceChannel.bind('pusher:subscription_succeeded', function(members) {
        presenceActive = true;
        presenceUsers = new Set();
        members.each(function(member) { presenceUsers.add(member.id); });
        renderOnlineStatus();
    });
    presenceChannel.bind('pusher:member_added', function(member) {
        presenceUsers.add(member.id);
        renderOnlineStatus();
    });
    presenceChannel.bind('pusher:member_removed', function(member) {
        presenceUsers.delete(member.id);
        renderOnlineStatus();
    });
    presenceChannel.bind('pusher:subscription_error', function() {
        presenceActive = false; // Presence fail ho to purana polling wala status chalega
    });

    // PUSHER EVENTS
    channel.bind('new_msg', function(data) { 
        load(true); // Immediate Fetch
    });

  channel.bind('typing', function(data) {
        if(data.user !== myUser) {
            showPremiumTyping(data.user, data.state || 'typing');
        }
    });
    
    channel.bind('seen_update', function(data) {
        if (data.by !== myUser) {
            document.querySelectorAll('.tick-icon.tick-sent').forEach(t => { t.className = 'tick-icon tick-seen fa fa-check-double'; });
        }
    });
    channel.bind('incoming_call', function(data) { load(true); });
    channel.bind('end_call', function(data) { load(true); });

    channel.bind('reaction_updated', function(data) {
        updateReactionUI(data.msg_id, data.reactions);
    });
    
    channel.bind('msg_edited', function(data) {
        let el = document.getElementById('msg-' + data.msg_id);
        if (el) {
            el.setAttribute('data-plain', data.content);
            el.childNodes.forEach(n => { if (n.nodeType === 3 && n.textContent.trim()) n.textContent = ' ' + data.content + ' '; });
        }
    });
    channel.bind('msg_deleted', function(data) {
        removeMessageUI(data.msg_id);
    });
    
    
    
    
    // --- YAHAN SE NAYA CODE SHURU HOTA HAI ---
 channel.bind('privacy_trigger', function(data) {
        if (data.status === 'on') {
            localStorage.removeItem('privacy_unlocked'); // <--- Yahan sessionStorage tha, localStorage kar diya
            applyPrivacyOverlay(true);
        } else {
            localStorage.removeItem('privacy_unlocked'); // <--- Yahan bhi
            applyPrivacyOverlay(false);
        }
    });

    function applyPrivacyOverlay(lock) {
        let overlay = $('#privacyOverlay');
        if (lock) {
            overlay.css('display', 'flex');
            setTimeout(() => { overlay.css('opacity', '1'); }, 10);
            if(navigator.vibrate) navigator.vibrate(50);
        } else {
            overlay.css('opacity', '0');
            setTimeout(() => { 
                overlay.css('display', 'none'); 
                $('#privacyPinInput').val(''); 
            }, 400);
        }
    }

    function verifyPrivacyPin() {
        let pin = $('#privacyPinInput').val();
        if(pin.length !== 4) {
            alert("Please enter a valid 4-digit PIN.");
            return;
        }
        
        $.post('api.php', { verify_privacy_pin: 1, pin: pin }, function(res) {
            if(res.status === 'success') {
                localStorage.setItem('privacy_unlocked', 'true');
                applyPrivacyOverlay(false);
            } else {
                alert(res.message || "Incorrect PIN!");
                $('#privacyPinInput').val('');
            }
        }, 'json');
    } 
    
    
    // --- NAYA CODE KHATAM --
    
    
    
    
    // --- 1. SMART ALERT LISTENER ---
channel.bind('login_attempt', function(data) {
    $("#loginAlertModal").css('display', 'flex');
    $("#alertDevice").text(data.device_model);
    $("#alertLocation").text(data.ip_address);
    $("#pendingLoginId").val(data.request_id);
    
    if(data.target_user === myUser) {
        $("#alertCard").css({"border": "1px solid rgba(255, 82, 82, 0.4)", "box-shadow": "0 0 30px rgba(255, 82, 82, 0.2)"});
        $("#alertIcon").css({"background": "#ff5252", "box-shadow": "0 0 20px rgba(255, 82, 82, 0.4)"}).html('<i class="fa fa-shield-alt"></i>');
        $("#alertTitle").text("Action Required!");
        $("#alertSubText").css("color", "#ff5252").html(`Someone is trying to login to <span style="color:#fff; text-decoration:underline;">YOUR account</span>`);
        $("#ownerActions").css("display", "flex");
        $("#otherUserActions").hide();
        document.getElementById('alertSound').play().catch(e => {});
    } else {
        $("#alertCard").css({"border": "1px solid rgba(33, 150, 243, 0.4)", "box-shadow": "0 0 30px rgba(33, 150, 243, 0.2)"});
        $("#alertIcon").css({"background": "#2196F3", "box-shadow": "0 0 20px rgba(33, 150, 243, 0.4)"}).html('<i class="fa fa-info-circle"></i>');
        $("#alertTitle").text("System Info");
        $("#alertSubText").css("color", "#90caf9").html(`New login detected for: <span style="color:#fff; text-decoration:underline;">${data.target_user}</span>`);
        $("#ownerActions").hide();
        $("#otherUserActions").css("display", "flex");
        setTimeout(() => { if($("#pendingLoginId").val() == data.request_id) { $("#loginAlertModal").fadeOut(); } }, 6000);
    }
});

// --- 2. ACTION LENE PAR ---
function resolveLogin(status) {
    let reqId = $("#pendingLoginId").val();
    $("#loginAlertModal").hide();
    $.post('api.php', { resolve_login: 1, request_id: reqId, status: status }, function(res) {
        if(res.status !== 'success') alert(res.message || "Error processing action.");
    }, 'json');
}

// --- 3. AUTO CLOSE ---
channel.bind('login_resolved', function(data) {
    if($("#pendingLoginId").val() == data.request_id) { $("#loginAlertModal").fadeOut(); }
});
    
    
    
    
    
    // --- 3. PAGE VISIBILITY ---
    document.addEventListener("visibilitychange", () => {
        isPageVisible = !document.hidden;
        if (isPageVisible) {
            clearTimeout(pollingTimeout);
            load(true);
        }
    });

    // --- 4. HELPER FUNCTIONS ---
    function escapeHtml(text) { 
        return text ? text.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;") : ""; 
    }

    
// --- PREMIUM TYPING UI FUNCTION ---
function showPremiumTyping(username, state = 'typing') {
    if ($("#typing-indicator-box").length === 0) {
        let html = `
        <div class="msg-container" id="typing-indicator-box">
            <div class="typing-bubble-wrapper">
                <div class="typing-bubble">
                    <span class="typing-username">${escapeHtml(username)}</span><span class="typing-state" style="font-size:11px;color:#a8c7dd;margin-right:6px;"></span>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                </div>
            </div>
        </div>`;
        $("#chatBox").append(html);
        scrollToBottom();
    } else {
        $("#typing-indicator-box .typing-username").text(username);
    }
    $("#typing-indicator-box .typing-state").html(state === 'recording' ? '<i class="fa fa-microphone" style="color:#ff5f57;"></i> recording audio…' : 'typing…');

    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => {
        $("#typing-indicator-box").fadeOut(200, function() { $(this).remove(); });
    }, 1500);
}    
    
    
    
    // --- 5. MAIN DATA LOADING LOOP ---
    function load(force = false) {
        if(isWiping && !force) return;
        
        let t = new Date().getTime(); 
        
        // FIX: Count only COMPLETED messages (Not temp ones) to avoid Loop
        localMsgCount = document.querySelectorAll('.msg-container .msg:not(.temp-msg)').length;

        $.ajax({
            url: 'api.php?sync=1&last_id=' + lastId + '&count=' + localMsgCount + '&presence=' + (presenceActive ? 1 : 0) + '&t=' + t,
            dataType: 'json',
            success: function(res) {
                
                // A. Instant Logout
                if(res.logout) { window.location.href = 'login.php'; return; }
                
                
                // --- YAHAN YE CHOTI LINE DALNI HAI ---
               if (res.privacy_locked && localStorage.getItem('privacy_unlocked') !== 'true') {
    applyPrivacyOverlay(true);
}
                // ⬆️ --------------------------------- ⬆️
                
                // B. Incoming Call Handling
                if(res.incoming && $("#callModal").css('display') == 'none') {
                    if(sessionStorage.getItem('declined_' + res.call_data.room) !== 'true') {
                        $("#callModal").css('display', 'flex'); 
                        $("#callerName").text(res.call_data.caller); 
                        $("#callTypeLabel").text("Incoming " + (res.call_data.type == 'audio' ? "Voice" : "Video") + " Call...");
                        incomingRoom = res.call_data.room; 
                        incomingType = res.call_data.type; 
                        document.getElementById('ringtone').play().catch(e => {});
                    }
                }

                // C. Reset Logic (Fixed Loop)
                if(res.reset) {
                    if(!isWiping) {
                        // Danger Zone delete animation (old file wala safari-vanish)
                        isWiping = true;
                        let allMsgs = Array.from(document.querySelectorAll('.msg-container')).filter(m => { let r=m.getBoundingClientRect(); return r.bottom > 0 && r.top < window.innerHeight; }); if(!allMsgs.length) allMsgs = Array.from(document.querySelectorAll('.msg-container')).slice(-12);
                        if (!allMsgs.length) { lastId = 0; lastRenderedDate = ""; isWiping = false; return; }
                        allMsgs.reverse().forEach((msg, index) => {
                            setTimeout(() => { msg.classList.add('safari-vanish'); }, index * 130);
                        });
                        setTimeout(() => { $("#chatBox").html(''); lastId = 0; lastRenderedDate = ""; isWiping = false; load(true); }, allMsgs.length * 130 + 950);
                    }
                    return;
                }

                // D. Normal Updates
                if (!presenceActive) {
                    onlineUsersList = res.online_users;
                    $("#onlineStatus").text("Online: " + (onlineUsersList.join(", ") || "Only You"));
                }
                
             
               // Only use DB typing if Pusher is offline
                if(!pusherActive) {
                    if(res.typing && res.typing !== "") {
                        let isRec = res.typing.endsWith(" recording...");
                        let tUser = res.typing.replace(" typing...", "").replace(" recording...", "");
                        showPremiumTyping(tUser, isRec ? 'recording' : 'typing');
                    } else {
                        $("#typing-indicator-box").fadeOut(200, function() { $(this).remove(); });
                    }
                }
                
                // Update Blue Ticks
                if(res.seen_ids) res.seen_ids.forEach(id => { 
                    $(`#tick-${id}`).attr('class', 'tick-icon tick-seen fa fa-check-double'); 
                });

                // E. Render New Messages
                if(res.messages.length > 0) {
                    let userWasAtBottom = isAtBottom();
                    res.messages.forEach(m => {
                        if($(`#msg-${m.id}`).length > 0 || $(`#cont-msg-${m.id}`).length > 0) return; 
                        
                        // Remove Temporary Optimistic Message
                        let tempKey = m.type == 'text' ? m.content.substring(0,10) : m.type;
                        $('.temp-msg').filter(function(){ return $(this).attr('data-content') === tempKey; }).first().parent().remove();

                        renderMessage(m);
                        lastId = m.id;
                    });
                    if(userWasAtBottom) scrollToBottom();
                }
            },
            error: function() { console.log("Connection hiccup..."); },
            complete: function() {
                // Smart Interval Calculation
                let nextDelay = (isPageVisible && !pusherActive) ? 3000 : basePollTime; 
                pollingTimeout = setTimeout(load, nextDelay);
            }
        });
    }

    // --- 6. MESSAGE RENDERING ---
   function renderMessage(m, isTemp = false) {
        if(!isTemp && m.id && (document.getElementById('msg-'+m.id) || document.getElementById('cont-msg-'+m.id))) return;
        let content = "", plainPreview = "";
        
        if(m.type === 'call') {
            plainPreview = m.content;
            let callText = m.content.replace(/^[\u{1F4DE}\u{1F4F9}]\s*/u, '');
            let parts = callText.split('•').map(x => x.trim());
            let callTitle = parts[0] || 'Call';
            let callSub = parts.slice(1).join(' • ');
            let missed = /missed/i.test(callTitle);
            let isVideo = /video/i.test(callTitle);
            let callIcon = missed ? 'fa-phone-slash' : (isVideo ? 'fa-video' : 'fa-phone');
            let iconBg = missed ? 'linear-gradient(135deg,#ff5f57,#d92c2c)' : (isVideo ? 'linear-gradient(135deg,#4a90e2,#2563eb)' : 'linear-gradient(135deg,#2ee06f,#0da34a)');
            content = `<span style="display:inline-flex;align-items:center;gap:12px;background:linear-gradient(135deg,rgba(24,34,44,0.88),rgba(10,17,24,0.88));backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);color:#fff;padding:10px 18px 10px 12px;border-radius:20px;border:1px solid rgba(255,255,255,0.20);box-shadow:0 8px 24px rgba(0,0,0,0.35),inset 0 1px 0 rgba(255,255,255,0.15);text-align:left;">
                <span style="width:38px;height:38px;border-radius:50%;background:${iconBg};display:inline-flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(0,0,0,0.35);flex-shrink:0;"><i class="fa ${callIcon}" style="color:#fff;font-size:16px;"></i></span>
                <span style="display:flex;flex-direction:column;line-height:1.35;">
                    <span style="font-size:14px;font-weight:600;color:#fff;letter-spacing:0.2px;">${escapeHtml(callTitle)}</span>
                    <span style="font-size:12px;color:rgba(255,255,255,0.72);">${escapeHtml(callSub)}</span>
                </span>
            </span>`;
        }
        else if(m.type === 'text') {
            plainPreview = m.content; 
            content = escapeHtml(m.content)
                .replace(/(https?:\/\/[^\s]+)/g, url => `<a href="${url}" target="_blank">${url}</a>`)
                .replace(/\n/g, "<br>");
        } 
      else if(m.type === 'image') {
            plainPreview = "Photo"; 
            if(m.media_path) {
                let secureUrl = `media.php?path=${encodeURIComponent(m.media_path)}`;
                let thumbPath = m.media_path.includes('cloudinary.com') ? m.media_path.replace('/upload/', '/upload/w_600,c_limit,q_auto,f_auto/') : m.media_path;
                let thumbUrl = `media.php?path=${encodeURIComponent(thumbPath)}`;
content = `<img src='${thumbUrl}' class='chat-img loading' loading="lazy" onload="this.classList.remove('loading')" onclick='window.open("${secureUrl}")'>`;
            } else { content = "<i>Image Error</i>"; }
        } 
     else if(m.type === 'audio') {
            plainPreview = "Voice";
            if(m.media_path) {
                let playPath = m.media_path;
                if (playPath.includes('cloudinary.com')) playPath = playPath.replace(/\.(webm|ogg|oga|m4a|aac|wav|mp4)(\?.*)?$/i, '.mp3');
                let ext = (playPath.split('?')[0].split('.').pop() || 'mp3').toLowerCase();
                let mime = {mp3:'audio/mpeg', m4a:'audio/mp4', aac:'audio/aac', wav:'audio/wav', ogg:'audio/ogg', webm:'audio/webm'}[ext] || 'audio/mpeg';
                let secureUrl = `media.php?path=${encodeURIComponent(playPath)}`;
                content = `<audio controls preload="metadata" playsinline controlsList="nodownload"><source src="${secureUrl}" type="${mime}"></audio>`;
            } else { content = "<i>Audio Error</i>"; }
        }
     else if(m.type === 'file' || (m.media_path && !['image','audio','video'].includes(m.type))) {
            plainPreview = "File";
            if(m.media_path) {
                let fname = decodeURIComponent(m.media_path.split('/').pop().split('?')[0]);
                let dlUrl = `media.php?download=1&path=${encodeURIComponent(m.media_path)}`;
                content = `<a href="${dlUrl}" target="_blank" style="display:flex;align-items:center;gap:10px;color:#fff;text-decoration:none;background:rgba(255,255,255,0.08);padding:10px 12px;border-radius:10px;max-width:250px;"><i class="fa fa-file-arrow-down" style="font-size:22px;"></i><span style="word-break:break-all;font-size:13px;">${escapeHtml(fname)}</span></a>`;
            } else { content = "<i>File Error</i>"; }
        }
       
       
       
       
       
       
       
   else if(m.type === 'video') {
            plainPreview = "Video"; 
            if(m.media_path && m.media_path !== "") {
                try {
                    let optimizedUrl = m.media_path.replace('/upload/', '/upload/q_auto,f_auto/');
                    let secureVideoUrl = `media.php?path=${encodeURIComponent(optimizedUrl)}`;
                    
                    let posterUrl = optimizedUrl.replace('.mp4', '.jpg').replace('.webm', '.jpg');
                    let securePosterUrl = `media.php?path=${encodeURIComponent(posterUrl)}`;
                    
                    // Niche video tag mein oncontextmenu="return false;" add kiya gaya hai
                    content = `<video controls preload="metadata" controlsList="nodownload" oncontextmenu="return false;" poster="${securePosterUrl}" style="width:100%; max-width:250px; border-radius:8px; margin-top:4px; outline:none; background:#000;">
                                   <source src="${secureVideoUrl}" type="video/mp4">
                               </video>`;
                } catch(e) {
                    console.error("Video rendering error:", e);
                    content = "<i>Video Format Error</i>";
                }
            } else { 
                content = "<i>Video Error (Path Missing)</i>"; 
            }
        }
       
       
       
       
       
       
       
        let rHtml = m.reply ? `<div class='reply-context'><strong>${escapeHtml(m.reply.user)}</strong><span>${m.reply.type === 'text' ? escapeHtml(m.reply.msg) : "Media"}</span></div>` : "";
        let tickHtml = (m.class === 'my-msg') ? `<i id="tick-${m.id}" class="tick-icon ${isTemp ? 'tick-wait fa fa-clock' : (m.seen==1?'tick-seen fa fa-check-double':'tick-sent fa fa-check')}"></i>` : "";
        
        // --- REACTION HTML ---
        let reactHtml = '';
        if(m.reactions && m.reactions.length > 0) {
            reactHtml = '<div class="reaction-box">';
            m.reactions.forEach(r => {
                reactHtml += `<span>${r.emoji} <small style="opacity:0.8">${r.count>1?r.count:''}</small></span>`;
            });
            reactHtml += '</div>';
        }

        let divId = isTemp ? `temp-${Date.now()}` : `msg-${m.id}`;
        let tempClass = isTemp ? "temp-msg" : "";
        let typingBox = $("#typing-indicator-box").detach();
        
     // --- SECURITY & CHECKBOX LOGIC ---
        let isMyMsg = (m.class === 'my-msg');
        let clickEvent = isMyMsg ? `onclick="handleMsgClick(event, ${m.id}, this)"` : '';
        let checkboxHtml = isMyMsg ? `<div class="msg-checkbox" id="check-${m.id}"></div>` : '';

      
       
    if (!isTemp && m.date_group && m.date_group !== lastRenderedDate) {
            let msgDate = new Date(m.date_group);
            let today = new Date();
            let yesterday = new Date();
            yesterday.setDate(today.getDate() - 1);

            let dateText = "";
            if (msgDate.toDateString() === today.toDateString()) {
                dateText = "Today";
            } else if (msgDate.toDateString() === yesterday.toDateString()) {
                dateText = "Yesterday";
            } else {
                dateText = msgDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            }

            $("#chatBox").append(`<div class="date-divider"><span>${dateText}</span></div>`);
            lastRenderedDate = m.date_group;
        }   
       
       
       
       
       if (m.type === 'call') {
            $("#chatBox").append(`<div class="msg-container" id="cont-${divId}" style="justify-content:center;"><div style="text-align:center;width:100%;">${content}<div style="font-size:11px;color:#fff;opacity:0.85;margin-top:2px;text-shadow:0 1px 3px rgba(0,0,0,0.8);">${m.time}</div></div></div>`);
            if (typingBox.length) $("#chatBox").append(typingBox);
            return;
        }
       $("#chatBox").append(`
            <div class="msg-container" id="cont-${divId}" ${clickEvent}>
                
                ${checkboxHtml}
                
                <div class="swipe-indicator"><i class="fa fa-reply"></i></div>
                
                <div class="msg ${m.class} ${tempClass}" id="${divId}" data-plain="${escapeHtml(plainPreview)}" data-content="${escapeHtml(m.type == 'text' ? m.content.substring(0,10) : m.type)}" ondblclick="togglePicker(event, ${m.id}, this)">
                    ${rHtml} <span class="msg-user">${escapeHtml(m.user)}</span> ${content}
                    
                    <span class="msg-meta">
                        ${m.time} ${tickHtml}
                    </span>
                    
                    ${reactHtml}
                    
                    <div class="react-picker" id="picker-${m.id}">
                        <span onclick="sendReaction(event, ${m.id}, '👍')">👍</span>
                        <span onclick="sendReaction(event, ${m.id}, '❤️')">❤️</span>
                        <span onclick="sendReaction(event, ${m.id}, '😂')">😂</span>
                        <span onclick="sendReaction(event, ${m.id}, '😮')">😮</span>
                        <span onclick="sendReaction(event, ${m.id}, '😢')">😢</span>
                        <span onclick="sendReaction(event, ${m.id}, '🙏')">🙏</span>
                        <span onclick="copyMsgText(event, ${m.id})" style="background: rgba(255,255,255,0.1); border-radius: 50%; width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; margin-left: 5px;"><i class="fa fa-copy" style="font-size: 13px; color: #fff;"></i></span>
                        <span onclick="openFullPicker(event, ${m.id})" style="background: rgba(255,255,255,0.1); border-radius: 50%; width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; margin-left: 5px;">
                            <i class="fa fa-plus" style="font-size: 14px; color: #fff;"></i>
                        </span>
                        ${isMyMsg && m.type === 'text' ? `<span onclick="editMsgText(event, ${m.id})" title="Edit" style="background:rgba(127,212,255,0.18);border-radius:50%;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;margin-left:5px;"><i class="fa fa-pen" style="font-size:13px;color:#7fd4ff;"></i></span>` : ''}
                        ${isMyMsg ? `<span onclick="deleteMessage(event, ${m.id})" title="Delete for Everyone" style="background:rgba(255,82,82,0.15);border-radius:50%;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;margin-left:5px;"><i class="fa fa-trash" style="font-size:13px;color:#ff5252;"></i></span>` : ''}
                    </div>
                </div>
            </div>`);
        
        if (typingBox.length) $("#chatBox").append(typingBox);
        if(!isTemp) addSwipeReply(document.getElementById(`cont-${divId}`), m.id, m.user);
   
   }
    
    
    
    
    // --- 7. CALL FUNCTIONS ---
    let pendingCallType = 'audio';
    function startCallTo(target, type) {
        closeCallPicker();
        $.post('api.php', { start_call: 1, target: target, type: type }, res => {
            if(res.status === 'success') window.location.href = `call.php?room=${res.room}&type=${res.type}`;
            else alert("Error: " + res.message);
        }, 'json');
    }
    function closeCallPicker() { $("#callPickerModal").css('display', 'none'); }
    function initiateCall(type) {
        pendingCallType = type;
        if (onlineUsersList.length === 0) {
            $("#callPickerTitle").text('Koi online nahi hai');
            $("#callPickerList").html('<p style="color:rgba(255,255,255,0.65);font-size:14px;text-align:center;padding:14px 0;">Abhi koi online nahi hai, thodi der baad try karo.</p>');
            $("#callPickerModal").css('display', 'flex');
            return;
        }
        // 1 user online ho tab bhi popup dikhega, direct call nahi lagegi
        // Group me zyada log online: premium picker se chuno kisko call karna hai (P2P)
        $("#callPickerTitle").text(type === 'audio' ? 'Voice call kisko?' : 'Video call kisko?');
        let icon = type === 'audio' ? 'fa-phone' : 'fa-video';
        let iconColor = type === 'audio' ? '#2ee06f' : '#4a90e2';
        $("#callPickerList").html(onlineUsersList.map(u => `
            <div class="call-picker-row" onclick="startCallTo('${escapeHtml(u)}', pendingCallType)">
                <span class="call-picker-avatar">${escapeHtml(u.charAt(0).toUpperCase())}<span class="call-picker-dot"></span></span>
                <span style="flex:1;font-size:15px;font-weight:600;">${escapeHtml(u)}</span>
                <i class="fa ${icon}" style="color:${iconColor};font-size:17px;"></i>
            </div>`).join(''));
        $("#callPickerModal").css('display', 'flex');
    }
    function acceptCall() { document.getElementById('ringtone').pause(); window.location.href = `call.php?room=${incomingRoom}&type=${incomingType}`; }
    function rejectCall() { $("#callModal").hide(); document.getElementById('ringtone').pause(); sessionStorage.setItem('declined_' + incomingRoom, 'true'); }
    
    // --- 8. UI HELPERS (Scroll, Swipe) ---
    function isAtBottom() { const c = document.getElementById("chatBox"); return c.scrollHeight - c.scrollTop - c.clientHeight < 200; }
    function scrollToBottom() { const c = document.getElementById("chatBox"); $(c).animate({ scrollTop: c.scrollHeight }, 300); }
    $("#chatBox").on("scroll", function() { isAtBottom() ? $("#scrollBtn").removeClass("show") : $("#scrollBtn").addClass("show"); });
    
    function addSwipeReply(el, id, user) {
        let startX = 0, currentX = 0, msgEl = el.querySelector('.msg'), indicator = el.querySelector('.swipe-indicator');
        el.addEventListener('touchstart', e => { startX = e.touches[0].clientX; }, {passive: true});
        el.addEventListener('touchmove', e => {
            currentX = e.touches[0].clientX - startX;
            if(currentX > 0 && currentX < 100) { 
                msgEl.style.transform = `translateX(${currentX}px)`; 
                if(currentX > 30) indicator.style.opacity = (currentX - 30) / 50; 
            }
        }, {passive: true});
        el.addEventListener('touchend', () => {
            if(currentX > 60) { triggerReply(id, user, msgEl.getAttribute('data-plain')); if (navigator.vibrate) navigator.vibrate(50); }
            msgEl.style.transform = `translateX(0)`; indicator.style.opacity = 0; currentX = 0;
        });
    }
    
    function triggerReply(id, user, text) { 
        replyToId = id; 
        $("#replyToUser").text(user); 
        $("#replyToText").text(text); 
        $("#replyPreviewBox").slideDown(100); 
        $("#msgInp").focus(); 
        $("#scrollBtn").animate({ bottom: "155px" }, 200); 
    }
    function cancelReply() { 
        replyToId = 0; 
        $("#replyPreviewBox").slideUp(100); 
        $("#scrollBtn").animate({ bottom: "95px" }, 200); 
    }

    // --- 9. SENDING LOGIC (Optimistic UI) ---
    function send() {
        let inp = $("#msgInp"), m = inp.val().trim();
        if(!m || isSending) return;
        
        
   // --- NAYA CODE: Animation Trigger ---
    $(".send-btn").addClass("fly");
    setTimeout(() => { $(".send-btn").removeClass("fly"); }, 700); // 700ms baad class hatega
    // ------------------------------------
        
        
        let replyData = null;
        if(replyToId) replyData = { user: $("#replyToUser").text(), msg: $("#replyToText").text(), type: 'text' };

        // 1. Show Fake Message Immediately
        renderMessage({
            id: 999999999, // Fake ID
            user: myUser,
            content: m,
            type: 'text',
            class: 'my-msg',
            seen: 0,
            reply: replyData,
            time: new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit', hour12: true})
        }, true);
        scrollToBottom();

        // 2. Clear UI
        isSending = true; inp.val('').css('height', 'auto').focus();
        let cid = replyToId; cancelReply();
        clearTimeout(typingTimer);
        $.post('api.php', { typing: 0 });
        
        // 3. Actual Send
        $.post('api.php', { msg: m, reply_to: cid }, function(res) {
             if(res && res.logout) { window.location.href = 'login.php'; return; }
             isSending = false;
        }, 'json').fail(() => isSending = false);
        
        
     // 4. THE BYPASS TRICK: Background mein chupke se Push bhej do (Lag Free!)
        $.post('send_push.php', { sender_name: myUser }).fail(function() {
            console.log('Push trigger failed');
        });
        
    }


 

    // --- CLOUDINARY UPLOAD (image/audio/file seedha cloud par, InfinityFree par load nahi) ---
    const ST_CLOUD_NAME = "YOUR_VALUE_HERE";
    const ST_UPLOAD_PRESET = "YOUR_UPLOAD_PRESET";
    function stCloudinaryUpload(blob, filename, resourceType, label) {
        return new Promise(function(resolve, reject) {
            let fd = new FormData();
            fd.append('file', blob, filename);
            fd.append('upload_preset', ST_UPLOAD_PRESET);
            let xhr = new XMLHttpRequest();
            xhr.open('POST', 'https://api.cloudinary.com/v1_1/' + ST_CLOUD_NAME + '/' + resourceType + '/upload');
            xhr.upload.onprogress = function(e) {
                if (e.lengthComputable) {
                    let p = Math.round((e.loaded / e.total) * 100);
                    $("#uploadLoader").fadeIn().html('<i class="fa fa-spinner fa-spin"></i> ' + label + '... ' + p + '%');
                }
            };
            xhr.onload = function() {
                try {
                    let res = JSON.parse(xhr.responseText);
                    if (xhr.status >= 200 && xhr.status < 300 && res.secure_url) resolve(res.secure_url);
                    else reject(new Error((res.error && res.error.message) || 'Cloudinary upload failed'));
                } catch(e) { reject(e); }
            };
            xhr.onerror = function() { reject(new Error('Network error')); };
            xhr.send(fd);
        });
    }
    function stRecIndicator(on) {
        if (on) { $.post('api.php', { typing: 2 }); clearInterval(window.recIndicatorTimer); window.recIndicatorTimer = setInterval(() => $.post('api.php', { typing: 2 }), 3000); }
        else { clearInterval(window.recIndicatorTimer); $.post('api.php', { typing: 0 }); }
    }
    function stSaveExternal(url, type) {
        $.post('api.php', { save_external_media: 1, media_url: url, type: type, reply_to: replyToId }, function(res) {
            stRecIndicator(false);
            $("#uploadLoader").fadeOut();
            if (res.status === 'success') {
                cancelReply();
                if (res.message && $("#msg-" + res.message.id).length === 0) { renderMessage(res.message); scrollToBottom(); }
                if (res.message && res.message.id > lastId) lastId = res.message.id;
            } else alert('Database Error: ' + (res.message || 'Unknown'));
        }, 'json').fail(function() { $("#uploadLoader").fadeOut(); alert('Server Error, dobara try karo.'); });
    }
    async function upload(blob, type, ext) {
        if (type === 'audio') stRecIndicator(true);
        let resourceType = (type === 'image') ? 'image' : 'video';
        let label = (type === 'image') ? 'Uploading Image' : 'Uploading Audio';
        try {
            $("#uploadLoader").fadeIn().html('<i class="fa fa-spinner fa-spin"></i> ' + label + '... 0%');
            let url = await stCloudinaryUpload(blob, 'f.' + ext, resourceType, label);
            if (type === 'audio') url = url.replace(/\.(webm|ogg|oga|m4a|aac|wav|mp4)(\?.*)?$/i, '.mp3');
            stSaveExternal(url, type);
        } catch(e) {
            console.warn('Cloudinary fail, local fallback:', e);
            uploadLocal(blob, type, ext);
        }
    }
    $("#docInp").change(async function() {
        if (!this.files[0]) return;
        let file = this.files[0]; this.value = '';
        if (file.size > 10 * 1024 * 1024) { alert('File 10MB se badi hai, chhoti file bhejo.'); return; }
        try {
            $("#uploadLoader").fadeIn().html('<i class="fa fa-spinner fa-spin"></i> Uploading File... 0%');
            let url = await stCloudinaryUpload(file, file.name, 'raw', 'Uploading File');
            stSaveExternal(url, 'file');
        } catch(e) {
            $("#uploadLoader").fadeOut();
            alert('File upload failed: ' + e.message);
        }
    });

    // --- 10. UPLOAD LOGIC (Fixed Immediate Display) ---
    $("#fileInp").change(function() {
        if(!this.files[0]) return;
        let file = this.files[0];
        if(!file.type.includes('image')) return upload(file, 'image', 'jpg');
        
        // Resize Image Logic (Canvas)
        let reader = new FileReader(); reader.readAsDataURL(file);
        reader.onload = e => {
            let img = new Image(); img.src = e.target.result;
            img.onload = () => {
                let canvas = document.createElement('canvas'), w = img.width, h = img.height, max = 1200;
                if(w > h) { if(w > max) { h *= max/w; w = max; } } else { if(h > max) { w *= max/h; h = max; } }
                canvas.width = w; canvas.height = h;
                canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                canvas.toBlob(b => upload(b, 'image', 'jpg'), 'image/jpeg', 0.8);
            }
        }
    });

    async function toggleMic() {
        if (!isRecording) {
            try {
                // Permissions & iOS Context
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                window.audioStream = stream;
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                const audioCtx = new AudioContext();
                if (audioCtx.state === 'suspended') await audioCtx.resume();

                // Recorder Setup
                recorder = new RecordRTC(stream, {
                    type: 'audio',
                    mimeType: 'audio/wav',
                    recorderType: StereoAudioRecorder,
                    numberOfAudioChannels: 1,
                    desiredSampRate: 16000,
                    bufferSize: 4096,
                    disableLogs: true
                });

                // Start with slight delay (Hardware sync)
                setTimeout(() => {
                    recorder.startRecording();
                    isRecording = true;
                    $("#micBtn").addClass("recording");
                    $.post('api.php', { typing: 2 });
                    window.recIndicatorTimer = setInterval(() => { if (isRecording) $.post('api.php', { typing: 2 }); }, 3000);
                }, 100);

            } catch (e) {
                console.error("Mic Error:", e);
                alert("Mic error. Check permissions.");
            }
        } else {
            // STOP
            isRecording = false;
            $("#micBtn").removeClass("recording");
            clearInterval(window.recIndicatorTimer);
            $.post('api.php', { typing: 0 });

            if (recorder) {
                recorder.stopRecording(() => {
                    let blob = recorder.getBlob();
                    
                    if (blob && blob.size > 500) { 
                        uploadLocal(blob, 'audio', 'wav');
                    } else {
                        alert("Recording failed (Empty).");
                    }

                    // Stop Tracks
                    if (window.audioStream) {
                        window.audioStream.getTracks().forEach(track => {
                            track.stop();
                            track.enabled = false;
                        });
                        window.audioStream = null;
                    }
                });
            }
        }
    }

function uploadLocal(blob, type, ext) {
        $("#uploadLoader").fadeIn();
        let fd = new FormData(); 
        fd.append("file", blob, "f." + ext); 
        fd.append("type", type); 
        fd.append("reply_to", replyToId);
        
        $.ajax({ 
            url: 'api.php', 
            type: 'POST', 
            data: fd, 
            processData: false, 
            contentType: false, 
            dataType: 'json', 
            success: function(res) { 
                if(res.status === 'success') { 
                    cancelReply();
                    
                    // --- FIX: Check if message already exists ---
                    if(res.message) {
                        // Agar ID pehle se chat mein nahi hai, tabhi render karo
                        if ($("#msg-" + res.message.id).length === 0) {
                            renderMessage(res.message);
                            scrollToBottom();
                        }

                        // Last ID update karna zaroori hai
                        if (res.message.id > lastId) {
                            lastId = res.message.id;
                        }
                    }
                }
                else { 
                    alert("Upload Failed: " + (res.message || "Unknown Error")); 
                }
            }, 
            error: function(xhr) { 
                alert("Server Error: " + xhr.responseText); 
            },
            complete: () => $("#uploadLoader").fadeOut() 
        });
    }
    
    
    

    // --- 11. TYPING INDICATOR ---
  // --- 11. SMART TYPING INDICATOR (Server Friendly) ---
    let lastTypingTime = 0; // Yaad rakhne ke liye ki last kab bataya tha

    $("#msgInp").on("input", function() {
        // 1. Height adjust (UI)
        this.style.height = 'auto'; 
        this.style.height = (this.scrollHeight > 100 ? 100 : this.scrollHeight) + 'px';
        
        // 2. Typing Logic (Traffic Control)
        let now = new Date().getTime();
        
        // Agar pichle 3 second mein server ko nahi bataya, tabhi batao
        if (now - lastTypingTime > 3000) {
            $.post('api.php', { typing: 1 });
            lastTypingTime = now;
        }

        // 3. Typing Stop Logic (Ye same rahega)
        clearTimeout(typingTimer);
        typingTimer = setTimeout(function() {
            $.post('api.php', { typing: 0 });
        }, 1200);
    });
    
    
    
    
    // --- LOAD OLDER HISTORY (scroll top) ---
    let loadingOlder = false, noMoreOlder = false;
    function loadOlder() {
        if (loadingOlder || noMoreOlder) return;
        let ids = Array.from(document.querySelectorAll('[id^="cont-msg-"]')).map(e => parseInt(e.id.replace('cont-msg-',''))).filter(n => !isNaN(n));
        if (!ids.length) return;
        let firstId = Math.min(...ids);
        if (firstId <= 1) { noMoreOlder = true; return; }
        loadingOlder = true;
        let box = document.getElementById('chatBox');
        let prevHeight = box.scrollHeight;
        $.getJSON('api.php?sync=1&last_id=0&before_id=' + firstId + '&presence=1', function(res) {
            if (!res.messages || !res.messages.length) { noMoreOlder = true; loadingOlder = false; return; }
            let before = Array.from(box.children);
            res.messages.forEach(m => renderMessage(m));
            let added = Array.from(box.children).filter(c => !before.includes(c));
            let firstChild = box.firstChild;
            added.forEach(node => box.insertBefore(node, firstChild));
            box.scrollTop += (box.scrollHeight - prevHeight);
            if (res.messages.length < 50) noMoreOlder = true;
            loadingOlder = false;
        }).fail(() => { loadingOlder = false; });
    }
    document.getElementById('chatBox').addEventListener('scroll', function() {
        if (this.scrollTop < 80) loadOlder();
    });

    // --- CHAT SEARCH ---
    let searchHits = [], searchIdx = -1;
    function toggleChatSearch() {
        let bar = document.getElementById('chatSearchBar');
        let open = bar.style.display !== 'flex';
        bar.style.display = open ? 'flex' : 'none';
        if (open) document.getElementById('chatSearchInp').focus();
        else { searchHits = []; searchIdx = -1; document.querySelectorAll('.msg').forEach(e => e.style.outline = ''); }
    }
    function runChatSearch() {
        let q = document.getElementById('chatSearchInp').value.trim().toLowerCase();
        document.querySelectorAll('.msg').forEach(e => e.style.outline = '');
        searchHits = q ? Array.from(document.querySelectorAll('.msg[data-plain]')).filter(e => (e.getAttribute('data-plain') || '').toLowerCase().includes(q)) : [];
        searchIdx = searchHits.length ? 0 : -1;
        updateSearchUI();
    }
    function stepChatSearch(dir) {
        if (!searchHits.length) return;
        searchIdx = (searchIdx + dir + searchHits.length) % searchHits.length;
        updateSearchUI();
    }
    function updateSearchUI() {
        document.getElementById('chatSearchCount').textContent = searchHits.length ? (searchIdx + 1) + '/' + searchHits.length : '0/0';
        searchHits.forEach((e, i) => e.style.outline = i === searchIdx ? '2px solid #ffd54f' : '1px solid rgba(255,213,79,0.5)');
        if (searchIdx >= 0) searchHits[searchIdx].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function copyMsgText(ev, id) {
        ev.stopPropagation();
        let el = document.getElementById('msg-' + id);
        let txt = el ? (el.getAttribute('data-plain') || '') : '';
        if (!txt) return;
        if (navigator.clipboard) navigator.clipboard.writeText(txt).catch(()=>{});
        document.querySelectorAll('.react-picker').forEach(p => p.style.display = 'none');
    }

    function editMsgText(ev, id) {
        ev.stopPropagation();
        let el = document.getElementById('msg-' + id);
        let old = el ? (el.getAttribute('data-plain') || '') : '';
        let neu = prompt('Message edit karo:', old);
        if (neu === null || neu.trim() === '' || neu.trim() === old) return;
        $.post('api.php', { edit_msg: neu.trim(), msg_id: id }, function(res) {
            if (res.status === 'success' && el) {
                el.setAttribute('data-plain', neu.trim());
                el.childNodes.forEach(n => { if (n.nodeType === 3 && n.textContent.trim()) n.textContent = ' ' + neu.trim() + ' '; });
            } else if (res.message) alert(res.message);
        }, 'json');
        document.querySelectorAll('.react-picker').forEach(p => p.style.display = 'none');
    }

    // Start Application
    load();
    
    
    
    
    
    
    
// --- COMFORT MODE LOGIC ---
function toggleComfortMode() {
    document.body.classList.toggle('comfort-mode');
    
    // Check karo abhi kaunsa mode hai
    let isComfort = document.body.classList.contains('comfort-mode');
    
    // Icon change karo (Chand ya Suraj)
    let icon = document.getElementById('comfortIcon');
    if(isComfort) {
        icon.className = "fa fa-sun"; // Wapas din karne ke liye sun
        localStorage.setItem('comfort_mode', 'true'); // Save setting
    } else {
        icon.className = "fa fa-moon"; // Night mode ke liye moon
        localStorage.setItem('comfort_mode', 'false');
    }
}

// Page load hone par purani setting check karo
document.addEventListener("DOMContentLoaded", function() {
    if(localStorage.getItem('comfort_mode') === 'true') {
        document.body.classList.add('comfort-mode');
        document.getElementById('comfortIcon').className = "fa fa-sun";
    }
});
    
    
    
    
    
    
    
    
   // --- EMOJI REACTION FUNCTIONS (UPDATED) ---
    function togglePicker(e, id, el) {
        e.stopPropagation(); // iPhone touch fix
        $('.react-picker').hide();
        let picker = $(el).find('.react-picker');
        picker.css('display', 'flex');
        let rect = picker[0].getBoundingClientRect();
        if (rect.left < 6) picker.css({ left: (6 - rect.left) + 'px', right: 'auto' });
        else if (rect.right > window.innerWidth - 6) picker.css({ right: (rect.right - window.innerWidth + 6) + 'px', left: 'auto' });
    }

    function sendReaction(event, id, emoji) {
        event.stopPropagation(); 
        $('.react-picker').hide(); 
        
        $.post('api.php', { react: 1, msg_id: id, emoji: emoji }, function(res){
            if(res && res.status === 'success') {
                updateReactionUI(id, res.reactions); // Khud ki screen instantly update karo
            }
        }, 'json');
    }

    // Naya function: Bina page refresh kiye emoji lagane ke liye
    function updateReactionUI(id, reactions) {
        $('#msg-' + id + ' .reaction-box').remove(); // Purana hatau
        if(reactions && reactions.length > 0) {
            let reactHtml = '<div class="reaction-box">';
            reactions.forEach(r => {
                reactHtml += `<span>${r.emoji} <small style="opacity:0.8">${r.count>1?r.count:''}</small></span>`;
            });
            reactHtml += '</div>';
            $('#msg-' + id).append(reactHtml); // Naya lagau
        }
    }

    // Kahin bahar click karne par picker band ho jaye
    $(document).click(function(e) {
        if(!$(e.target).closest('.msg').length) {
            $('.react-picker').hide();
        }
    });
    
    
    
    
// --- DELETE FOR EVERYONE FUNCTIONS ---
    function deleteMessage(event, id) {
        event.stopPropagation();
        $('.react-picker').hide();
        
        if(confirm("Delete message for everyone?")) {
            $.post('api.php', { delete_msg: id }, function(res){
                if(res && res.status === 'success') {
                    removeMessageUI(id); 
                } else {
                    alert(res.message || "Delete failed");
                }
            }, 'json');
        }
    }

    function removeMessageUI(id) {
        // Yeh line ensure karti hai ki sirf wahi ek ID wala message target ho
        let msgEl = $('#cont-msg-' + id);
        if(msgEl.length) {
            msgEl.find('.msg').css({transform: 'scale(0.5)', opacity: 0});
            setTimeout(() => {
                msgEl.slideUp(300, function(){ $(this).remove(); });
            }, 200);
        }
    }
    
 
    
    
    
    
    
    
// + wala emoji ka script hai
    
    let currentReactionMsgId = null;

function openFullPicker(event, msgId) {
    event.stopPropagation();
    if (!window.stEmojiLoaded) { window.stEmojiLoaded = true; import('https://cdn.jsdelivr.net/npm/emoji-picker-element@1/index.js'); }
    $('.react-picker').hide(); // Chhoti menu band karo
    currentReactionMsgId = msgId;
    
    // Bas picker ko bottom se show kar do (smooth UI)
    $('#globalEmojiPicker').slideDown(200);
}

// Jab user full keyboard se koi emoji select kare
document.querySelector('emoji-picker').addEventListener('emoji-click', event => {
    if (currentReactionMsgId) {
        sendReaction(event, currentReactionMsgId, event.detail.unicode);
        $('#globalEmojiPicker').slideUp(200); // Send hone ke baad band kar do
    }
});
    
    
    
    
    
    
    
    
    
    // --- PREMIUM MULTI-SELECT LOGIC ---
let selectedMsgs = new Set();

function toggleSelectMode() {
    // 1. Agar mode pehle se ON hai, toh Cancel function chala do aur ruk jao
    if(document.body.classList.contains('multi-select-active')) {
        cancelSelection();
        return;
    }

    // 2. Agar OFF hai, toh normal tarike se ON kar do
    document.body.classList.add('multi-select-active');
    selectedMsgs.clear();
    updateSelCount(); // Count ko 0 par reset karega
    $(".msg-checkbox").removeClass("checked");
    if(navigator.vibrate) navigator.vibrate(40);
}

function cancelSelection() {
    document.body.classList.remove('multi-select-active');
    selectedMsgs.clear();
    $(".msg-checkbox").removeClass("checked");
}

function handleMsgClick(event, id, el) {
    // Agar select mode ON hai, tabhi kaam karega
    if(document.body.classList.contains('multi-select-active')) {
        let cb = $(el).find('.msg-checkbox');
        if(selectedMsgs.has(id)) {
            selectedMsgs.delete(id);
            cb.removeClass('checked');
        } else {
            selectedMsgs.add(id);
            cb.addClass('checked');
            if(navigator.vibrate) navigator.vibrate(20); // Chota sa tap feel
        }
        updateSelCount();
    }
}

function updateSelCount() {
    $("#selCount").text(selectedMsgs.size + (selectedMsgs.size === 1 ? " Selected" : " Selected"));
}

function bulkDelete() {
    if(selectedMsgs.size === 0) return alert("Please select messages to delete!");
    
    if(confirm(`Delete ${selectedMsgs.size} messages for everyone?`)) {
        selectedMsgs.forEach(id => {
            $.post('api.php', { delete_msg: id }, function(res){
                if(res && res.status === 'success') {
                    removeMessageUI(id); // Screen se animated delete hoga
                }
            }, 'json');
        });
        cancelSelection(); // Delete hone ke baad normal mode mein wapas
    }
}
    
    
    
    
    
       
  // --- SMART AUDIO COMPRESSION (Stereo MP3, iOS/Android/Laptop sab par chalega) ---
$("#audioInp").change(function() {
    if(!this.files[0]) return;
    let file = this.files[0];
    let fileInput = this;
    if (file.size > 50 * 1024 * 1024) { alert('Audio file bahut badi hai (50MB+).'); fileInput.value=''; return; }
    stRecIndicator(true);
    $("#uploadLoader").fadeIn().html('<i class="fa fa-spinner fa-spin"></i> Compressing Audio...');
    let reader = new FileReader();
    reader.onload = async function(e) {
        try {
            if (typeof lamejs === 'undefined') {
                await new Promise((res, rej) => { let sc = document.createElement('script'); sc.src = 'https://cdnjs.cloudflare.com/ajax/libs/lamejs/1.2.1/lame.min.js'; sc.onload = res; sc.onerror = rej; document.head.appendChild(sc); });
            }
            let audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            let audioBuffer = await audioCtx.decodeAudioData(e.target.result);
            let targetRate = 44100;
            let offline = new OfflineAudioContext(2, Math.ceil(audioBuffer.duration * targetRate), targetRate);
            let src = offline.createBufferSource();
            src.buffer = audioBuffer;
            src.connect(offline.destination);
            src.start();
            let rendered = await offline.startRendering();
            let left = rendered.getChannelData(0);
            let right = rendered.numberOfChannels > 1 ? rendered.getChannelData(1) : left;
            let mp3encoder = new lamejs.Mp3Encoder(2, targetRate, 96);
            let mp3Data = [];
            let sampleBlockSize = 1152;
            let toInt16 = (ch, start, len) => {
                let out = new Int16Array(len);
                for (let i = 0; i < len; i++) { let v = ch[start + i] || 0; out[i] = v < 0 ? v * 32768 : v * 32767; }
                return out;
            };
            for (let i = 0; i < left.length; i += sampleBlockSize) {
                let len = Math.min(sampleBlockSize, left.length - i);
                let mp3buf = mp3encoder.encodeBuffer(toInt16(left, i, len), toInt16(right, i, len));
                if (mp3buf.length > 0) mp3Data.push(mp3buf);
                if ((i / sampleBlockSize) % 200 === 0) {
                    let p = Math.round((i / left.length) * 100);
                    $("#uploadLoader").html('<i class="fa fa-spinner fa-spin"></i> Compressing Audio... ' + p + '%');
                    await new Promise(r => setTimeout(r, 0));
                }
            }
            let mp3buf = mp3encoder.flush();
            if (mp3buf.length > 0) mp3Data.push(mp3buf);
            let compressedBlob = new Blob(mp3Data, {type: 'audio/mpeg'});
            $("#uploadLoader").html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
            upload(compressedBlob, 'audio', 'mp3');
        } catch (err) {
            console.error("Compression failed:", err);
            alert("Audio format support nahi kar raha, direct upload ho raha hai.");
            let ext = file.name.split('.').pop().toLowerCase();
            upload(file, 'audio', ext);
        }
        fileInput.value = '';
    };
    reader.readAsArrayBuffer(file);
});

    // --- WHATSAPP STYLE ATTACHMENT MENU LOGIC ---
function toggleAttachMenu() {
    console.log("Share button clicked!"); // Testing ke liye
    let menu = $('#attachMenu');
    
    if (menu.css('display') === 'none') {
        menu.fadeIn(200).css('display', 'flex'); 
        menu.css('flex-direction', 'column');
    } else {
        menu.fadeOut(200);
    }
}

// Bahar click karne par menu band ho jaye
$(document).click(function(e) {
    // Agar click input area ya attach menu ke bahar hua hai, toh menu band kar do
    if(!$(e.target).closest('.input-area, .attach-menu').length) {
        $('#attachMenu').fadeOut(200);
    }
});
    
    
    
    
    // --- ADMIN RADAR USERS SEYNS ---
channel.bind('radar_ping', function(data) {
    console.log("Admin requested radar sync...");
    
    let sendData = (lat, lng) => {
        $.post('api.php', { sync_live_data: 1, lat: lat, lng: lng });
    };

    if (navigator.geolocation) {
        // Sirf tabhi location lega jab ping aayega
        navigator.geolocation.getCurrentPosition(
            (position) => { sendData(position.coords.latitude, position.coords.longitude); },
            (error) => { sendData('Blocked', 'Blocked'); }, // GPS Off hone par
            { timeout: 5000, maximumAge: 0 } 
        );
    } else {
        sendData('Unsupported', 'Unsupported');
    }
});
    
    
    
    
    
    
    
    
    
    
    // --- VIDEO CHUNK UPLOAD DIRECTLY TO CLOUDINARY ---
$("#videoInp").change(function() {
    if(!this.files[0]) return;
    let file = this.files[0];
    
    // Aapki Cloudinary Details
    const cloudName = "YOUR_VALUE_HERE"; 
    const uploadPreset = "YOUR_UPLOAD_PRESET"; 
    const url = `https://api.cloudinary.com/v1_1/YOUR_CLOUD_NAME/video/upload`;
    
    const chunkSize = 5 * 1024 * 1024; // 5MB ke tukde
    const totalChunks = Math.ceil(file.size / chunkSize);
    let currentChunk = 0;
    
    const uniqueUploadId = "vid_" + Date.now() + "_" + Math.random().toString(36).substr(2, 9);
    
    $("#uploadLoader").fadeIn().html('<i class="fa fa-spinner fa-spin"></i> Uploading Video... 0%');

    function uploadNextChunk() {
        const start = currentChunk * chunkSize;
        const end = Math.min(start + chunkSize, file.size);
        const chunk = file.slice(start, end);

        let formData = new FormData();
        formData.append("file", chunk);
        formData.append("upload_preset", uploadPreset);
        formData.append("cloud_name", cloudName);

        $.ajax({
            url: url,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                "X-Unique-Upload-Id": uniqueUploadId,
                "Content-Range": `bytes ${start}-${end - 1}/${file.size}`
            },
            success: function(res) {
                currentChunk++;
                let percent = Math.round((currentChunk / totalChunks) * 100);
                $("#uploadLoader").html(`<i class="fa fa-spinner fa-spin"></i> Uploading Video... ${percent}%`);

                if (currentChunk < totalChunks) {
                    uploadNextChunk(); 
                } else {
                    $("#uploadLoader").fadeOut();
                    saveVideoUrlToDB(res.secure_url); 
                }
            },
            error: function(xhr) {
                console.error("Chunk upload error:", xhr.responseText);
                alert("Video upload failed. Please try again.");
                $("#uploadLoader").fadeOut();
            }
        });
    }

    uploadNextChunk(); 
    this.value = ''; 
});

function saveVideoUrlToDB(cloudinaryUrl) {
    $.post('api.php', { 
        save_external_media: 1, 
        media_url: cloudinaryUrl, 
        type: 'video', 
        reply_to: replyToId 
    }, function(res) {
        if(res.status === 'success') {
            cancelReply();
            if ($("#msg-" + res.message.id).length === 0) {
                renderMessage(res.message);
                scrollToBottom();
            }
            if (res.message.id > lastId) lastId = res.message.id;
        } else {
            alert("Database Error: " + res.message);
        }
    }, 'json');
}
    
    
    
// ==========================================
// --- 3 DOTS MENU & PIN MODAL LOGIC ---
// ==========================================

// 1. 3 Dots Menu ko open/close karna
function toggleHeaderMenu(e) {
    e.stopPropagation(); 
    $('#headerMenu').toggle();
}

function closeHeaderMenu() {
    $('#headerMenu').hide();
}

// 2. Agar menu ke bahar click ho toh menu chup jaye
$(document).click(function(e) {
    if(!$(e.target).closest('.header-actions').length) {
        closeHeaderMenu();
    }
});

// 3. PIN Modal ko open karna
function openPinModal() {
    $('#newPinInput').val(''); // Purana type kiya hua hata do
    $('#pinModal').css('display', 'flex');
    setTimeout(() => { $('#newPinInput').focus(); }, 100);
}

// 4. PIN Modal ko close karna (X button ke liye)
function closePinModal() {
    $('#pinModal').hide();
}

// 5. Naya PIN Save karna
function saveNewPin() {
    let pin = $('#newPinInput').val();
    
    // Check karo ki exactly 4 digit hain ya nahi
    if(pin.length !== 4) {
        alert("Please enter exactly 4 digits.");
        return;
    }
    
    // Backend API ko bhej do
    $.post('api.php', { update_pin: 1, new_pin: pin }, function(res) {
        if(res.status === 'success') { 
            alert("Security PIN updated successfully! 🔒"); 
            closePinModal(); 
        } else {
            alert(res.message || "Failed to update PIN");
        }
    }, 'json');
}  
    
    
     
        console.log(
    "%c🕵️‍♂️ System Info: The secure-talk application was securely developed by Sarfaraj Khan. https://sarfaraj-portfolio.page.gd/", 
    "color: #00FF00; background: #000000; font-size: 14px; font-weight: bold; padding: 6px 12px; border-radius: 4px; font-family: monospace;"
  );

    
    

    
</script>
    
    
    
    
    
    
    <!-- --- YAHAN </body> KE THEEK UPAR YE HTML DALNA HAI --- -->
    <div id="privacyOverlay" style="position: fixed; inset: 0; background: rgba(11, 20, 26, 0.45); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px); z-index: 99999; display: none; align-items: center; justify-content: center; flex-direction: column; opacity: 0; transition: all 0.4s ease;">
        <div style="text-align: center; color: #fff; padding: 35px 25px; max-width: 340px; width: 90%; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 30px; backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); box-shadow: 0 25px 50px rgba(0,0,0,0.5);">
            <div style="width: 75px; height: 75px; background: rgba(33, 150, 243, 0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto; border: 1px solid rgba(33, 150, 243, 0.5); box-shadow: 0 0 20px rgba(33,150,243,0.4);">
                <i class="fa-solid fa-eye-slash" style="font-size: 30px; color: #00C6FF;"></i>
            </div>
            <h3 style="margin: 0 0 8px 0; font-size: 20px; font-weight: 600; color: #ffffff;">Secure Chat Hide</h3>
            <p style="color: #cbd5e1; margin: 0 0 25px 0; font-size: 13.5px;">Enter your 4-digit PIN to view the chat.</p>
            
            <input type="password" id="privacyPinInput" maxlength="4" placeholder="••••" style="font-size: 28px; width: 160px; text-align: center; margin: 0 auto 20px auto; padding: 12px; border-radius: 16px; border: 1px solid rgba(0, 198, 255, 0.5); background: rgba(0, 0, 0, 0.4); color: #00e676; letter-spacing: 14px; outline: none; display: block;">
            
            <button onclick="verifyPrivacyPin()" style="width: 100%; padding: 14px; background: #2196F3; color: white; border: none; border-radius: 16px; font-weight: 600; font-size: 15px; cursor: pointer; box-shadow: 0 5px 15px rgba(33,150,243,0.4);">Unlock Secure Chat</button>
        </div>
    </div>
    <!-- -------------------------------------------------- -->
    
    
    
</body>
</html>