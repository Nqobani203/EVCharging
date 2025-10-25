<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include 'db.php';

if($_SERVER['REQUEST_METHOD']!=='POST'){
  http_response_code(405);
  echo json_encode(['status'=>'error','message'=>'Method Not Allowed']);
  exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = intval($input['booking_id'] ?? 0);
if(!$id){
  http_response_code(400);
  echo json_encode(['status'=>'error','message'=>'booking_id required']);
  exit;
}

// fetch booking + user email
$stmt = $conn->prepare(
  "SELECT b.battery_soc,b.duration,b.charge_type,b.rate,u.email
     FROM bookings b
     JOIN users u ON b.user_id=u.id
     WHERE b.id=?"
);
$stmt->bind_param("i",$id);
$stmt->execute();
$res = $stmt->get_result();
if($res->num_rows===0){
  http_response_code(404);
  echo json_encode(['status'=>'error','message'=>'Booking not found']);
  exit;
}
$row = $res->fetch_assoc();

// mark verified (optional)
$u = $conn->prepare("UPDATE bookings SET verified=1 WHERE id=?");
$u->bind_param("i",$id);
$u->execute();

// respond with details + “Charge” label
echo json_encode([
  'status'=>'success',
  'email'=>$row['email'],
  'battery_soc'=>intval($row['battery_soc']),
  'duration'=>intval($row['duration']),
  'charge_type'=>$row['charge_type'],
  'rate'=>floatval($row['rate']),
  'button_label'=>'Charge'
]);
