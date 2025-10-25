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

// 1  Handle Booking Detail Fetch
if (isset($input['booking_id'])) {
    $id = intval($input['booking_id']);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'booking_id required']);
        exit;
    }

    $stmt = $conn->prepare(
        "SELECT b.duration, b.charge_type, b.rate, u.email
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

    // Get global SOC
    $soc_res = $conn->query("SELECT soc FROM global_soc LIMIT 1");
    $global_soc = ($soc_res->num_rows > 0) ? intval($soc_res->fetch_assoc()['soc']) : null;

    // Mark booking as verified (optional)
    $u = $conn->prepare("UPDATE bookings SET verified = 1 WHERE id = ?");
    $u->bind_param("i", $id);
    $u->execute();

    echo json_encode([
        'status' => 'success',
        'email' => $row['email'],
        'battery_soc' => $global_soc, // now from global_soc
        'duration' => intval($row['duration']),
        'charge_type' => $row['charge_type'],
        'rate' => floatval($row['rate']),
        'button_label' => 'Charge'
    ]);
    exit;
}

// 2 Handle OTP Verification
elseif (isset($input['otp'])) {
    $otp = $input['otp'];
    if (!$otp) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'OTP required']);
        exit;
    }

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

    // Check if booking has expired
    $end = date('Y-m-d H:i:s', strtotime("{$b['slot_time']} +{$b['duration']} minutes"));
    if (date('Y-m-d H:i:s') > $end) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Booking expired']);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'booking_id' => $b['id']
    ]);
    exit;
}

// 3️ Handle Global SOC Update from Hardware
elseif (isset($input['soc'])) {
    $soc = intval($input['soc']);

    if ($soc < 0 || $soc > 100) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'SOC must be between 0 and 100']);
        exit;
    }

    // Optional: add a simple secret key check
    // if (!isset($input['key']) || $input['key'] !== 'your-secret-key') {
    //     http_response_code(403);
    //     echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    //     exit;
    // }

    // Insert or update SOC
    $check = $conn->query("SELECT id FROM global_soc LIMIT 1");
    if ($check->num_rows === 0) {
        $stmt = $conn->prepare("INSERT INTO global_soc (soc) VALUES (?)");
        $stmt->bind_param("i", $soc);
    } else {
        $stmt = $conn->prepare("UPDATE global_soc SET soc = ?, updated_at = NOW() WHERE id = 1");
        $stmt->bind_param("i", $soc);
    }
    $stmt->execute();

    echo json_encode([
        'status' => 'success',
        'message' => 'SOC updated successfully',
        'soc' => $soc
    ]);
    exit;
}

// 4️ Invalid / Missing Parameters
else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Required parameter missing: otp, booking_id, or soc']);
    exit;
}
?>
