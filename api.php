<?php
header('Content-Type: application/json');
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'trusted_notifications';
$pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
$action = $_GET['action'] ?? '';
define('APP_SECRET', 'demo-secret-change-me');
function jsonExit($data){ echo json_encode($data); exit; }

if($action === 'list'){
  $stmt = $GLOBALS['pdo']->query('SELECT * FROM events ORDER BY created_at DESC LIMIT 500');
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  jsonExit(['ok'=>true,'rows'=>$rows]);
}

if($action === 'create_event'){
  $input = json_decode(file_get_contents('php://input'), true);
  $type = $input['event_type'] ?? 'Unknown';
  $user = $input['user_identifier'] ?? 'user@example.com';
  $channel = $input['preferred_channel'] ?? 'email';
  $payload = json_encode($input['payload'] ?? []);
  $token = hash_hmac('sha256', $type . '|' . $user . '|' . time(), APP_SECRET);
  $stmt = $pdo->prepare('INSERT INTO events (event_type, user_identifier, preferred_channel, payload, hmac_token) VALUES (?,?,?,?,?)');
  $stmt->execute([$type,$user,$channel,$payload,$token]);
  jsonExit(['ok'=>true,'id'=>$pdo->lastInsertId(),'hmac'=>$token]);
}

if($action === 'send'){
  $id = intval($_GET['id'] ?? 0);
  if(!$id) jsonExit(['ok'=>false,'error'=>'missing id']);
  $stmt = $pdo->prepare('SELECT * FROM events WHERE id=?');
  $stmt->execute([$id]);
  $ev = $stmt->fetch(PDO::FETCH_ASSOC);
  if(!$ev) jsonExit(['ok'=>false,'error'=>'not found']);
  $attempts = $ev['attempts'] + 1;
  $successChance = max(0.2, 1 - $attempts*0.25);
  $rand = mt_rand() / mt_getrandmax();
  $delivered = ($rand < $successChance) ? 1 : 0;
  $stmt = $pdo->prepare('UPDATE events SET attempts=?, delivered=?, last_attempt=NOW() WHERE id=?');
  $stmt->execute([$attempts, $delivered, $id]);
  $out = [
    'ok'=>true,
    'id'=>$id,
    'delivered'=>$delivered,
    'attempts'=>$attempts,
    'outbound_preview'=>[ 'to'=>$ev['user_identifier'], 'channel'=>$ev['preferred_channel'], 'payload'=>json_decode($ev['payload'],true), 'trusted_token'=>$ev['hmac_token'] ]
  ];
  jsonExit($out);
}

if($action === 'retry'){
  $id = intval($_GET['id'] ?? 0);
  if(!$id) jsonExit(['ok'=>false,'error'=>'missing id']);
  $stmt = $pdo->prepare('SELECT * FROM events WHERE id=?'); $stmt->execute([$id]); $ev = $stmt->fetch(PDO::FETCH_ASSOC);
  if(!$ev) jsonExit(['ok'=>false,'error'=>'not found']);
  if($ev['delivered']) jsonExit(['ok'=>false,'error'=>'already delivered']);
  if($ev['attempts'] >= 3) jsonExit(['ok'=>false,'error'=>'max attempts reached']);
  header('Location: ?action=send&id=' . $id);
  exit;
}

if($action === 'export_csv'){
  $stmt = $pdo->query('SELECT id,event_type,user_identifier,preferred_channel,delivered,attempts,created_at FROM events ORDER BY created_at DESC LIMIT 1000');
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment; filename="events_export.csv"');
  $out = fopen('php://output','w');
  fputcsv($out,array_keys($rows[0] ?? ['id','event_type']));
  foreach($rows as $r) fputcsv($out,$r);
  exit;
}

jsonExit(['ok'=>false,'error'=>'unknown action']);
