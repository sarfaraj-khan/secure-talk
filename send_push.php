<?php
// send_push.php - NO HEADACHE VERSION (100% Working)

if (isset($_POST['sender_name'])) {
    $sender_name = $_POST['sender_name'];

    // --- 🚀 BULLETPROOF LIMITER LOGIC START ---
    $limit_file = __DIR__ . '/push_limit.txt'; 
    $now = time();
    $push_count = 0;
    
    if (file_exists($limit_file)) {
        $content = @file_get_contents($limit_file); 
        $data = explode(',', $content);
        $last_time = intval($data[0] ?? 0);
        $push_count = intval($data[1] ?? 0);
        
        // Timer 5 minutes (300 seconds)
        if ($now - $last_time > 300) {
            $push_count = 0;
        }
    }
    
    // Agar 3 notifications ja chuke hain, toh limit lag jayegi
    if ($push_count >= 3) {
        exit; // Exit silently, no push
    }
    
    // Naya count save karo
    @file_put_contents($limit_file, $now . ',' . ($push_count + 1));
    // --- 🚀 BULLETPROOF LIMITER LOGIC END ---


    // --- NORMAL ONESIGNAL PUSH CODE ---
    $app_id = "c1a8b869-a2da-472a-ab0f-891652da2498";
    $rest_api_key = "YOUR_VALUE_HERE";

    $fields = array(
        'app_id' => $app_id,
        'included_segments' => array('All'), // 🔴 SABKO BHEJEGA, KOI ERROR NAHI AAYEGA
        
        'contents' => array("en" => "New encrypted message from " . $sender_name . " 🔒"),
        'headings' => array("en" => "Secure Talk: " . $sender_name), 
        
        'url' => 'https://secure-talk.42web.io/',
        
        // 🔴 WHATSAPP TRICK: Purana notification hi update hoga
        'collapse_id' => 'secure_global_chat'
    );

    $fields_json = json_encode($fields);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json; charset=utf-8',
        'Authorization: Basic ' . $rest_api_key
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
    curl_setopt($ch, CURLOPT_HEADER, FALSE);
    curl_setopt($ch, CURLOPT_POST, TRUE);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_json);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3); 

    curl_exec($ch);
    curl_close($ch);
}
?>