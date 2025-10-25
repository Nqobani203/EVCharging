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
$otp = $input['otp'] ?? '';
if(!$otp){
  http_response_code(400);
  echo json_encode(['status'=>'error','message'=>'OTP required']);
  exit;
}

// find booking by OTP (only un-verified)
$stmt = $conn->prepare(
  "SELECT id, slot_time, duration 
     FROM bookings 
     WHERE otp=? AND verified=0"
);
$stmt->bind_param("s",$otp);
$stmt->execute();
$res = $stmt->get_result();
if($res->num_rows===0){
  http_response_code(401);
  echo json_encode(['status'=>'error','message'=>'Invalid or used OTP']);
  exit;
}
$b = $res->fetch_assoc();

// check expiry
$end = date('Y-m-d H:i:s', strtotime("{$b['slot_time']} +{$b['duration']} minutes"));
if(date('Y-m-d H:i:s') > $end){
  http_response_code(403);
  echo json_encode(['status'=>'error','message'=>'Booking expired']);
  exit;
}

// success → return booking_id
echo json_encode([
  'status'=>'success',
  'booking_id'=>$b['id']
]);
