<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Determine which operation to perform based on input parameters
if (isset($input['booking_id'])) {
    // Handle booking details request
    $id = intval($input['booking_id']);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'booking_id required']);
        exit;
    }

    // fetch booking + user email
    $stmt = $conn->prepare(
        "SELECT b.battery_soc, b.duration, b.charge_type, b.rate, u.email
         FROM bookings b
         JOIN users u ON b.user_id = u.id
         WHERE b.id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Booking not found']);
        exit;
    }
    $row = $res->fetch_assoc();

    // mark verified (optional)
    $u = $conn->prepare("UPDATE bookings SET verified = 1 WHERE id = ?");
    $u->bind_param("i", $id);
    $u->execute();

    // respond with details + "Charge" label
    echo json_encode([
        'status' => 'success',
        'email' => $row['email'],
        'battery_soc' => intval($row['battery_soc']),
        'duration' => intval($row['duration']),
        'charge_type' => $row['charge_type'],
        'rate' => floatval($row['rate']),
        'button_label' => 'Charge'
    ]);
} elseif (isset($input['otp'])) {
    // Handle OTP verification request
    $otp = $input['otp'];
    if (!$otp) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'OTP required']);
        exit;
    }

    // find booking by OTP (only un-verified)
    $stmt = $conn->prepare(
        "SELECT id, slot_time, duration 
         FROM bookings 
         WHERE otp = ? AND verified = 0"
    );
    $stmt->bind_param("s", $otp);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Invalid or used OTP']);
        exit;
    }
    $b = $res->fetch_assoc();

    // check expiry
    $end = date('Y-m-d H:i:s', strtotime("{$b['slot_time']} +{$b['duration']} minutes"));
    if (date('Y-m-d H:i:s') > $end) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Booking expired']);
        exit;
    }

    // success → return booking_id
    echo json_encode([
        'status' => 'success',
        'booking_id' => $b['id']
    ]);
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Either booking_id or otp parameter required']);
}