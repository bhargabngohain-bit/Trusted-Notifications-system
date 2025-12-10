<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=trusted_notifications', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$types=['OTP','PaymentAlert','LoginAlert','Renewal','FraudAlert'];
$channels=['sms','email','push','inapp'];
for($i=0;$i<1000;$i++){
  $t = $types[array_rand($types)];
  $ch = $channels[array_rand($channels)];
  $user = ($ch==='email') ? "user{$i}@example.com" : '+91' . rand(6000000000,9999999999);
  $payload = json_encode(['note'=>'demo','seed'=>$i]);
  $token = hash_hmac('sha256', $t.'|'.$user.'|'.time().'|'.$i, 'demo-secret-change-me');
  $stmt = $pdo->prepare('INSERT INTO events (event_type,user_identifier,preferred_channel,payload,hmac_token) VALUES (?,?,?,?,?)');
  $stmt->execute([$t,$user,$ch,$payload,$token]);
}
echo "done";
