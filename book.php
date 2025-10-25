<?php
session_start();
include "db.php";
include "Gmail.php"; // Updated sendOTP function

$user_id = $_SESSION['user_id'];
$email_result = $conn->query("SELECT email FROM users WHERE id = $user_id");
$email_row = $email_result->fetch_assoc();
$email = $email_row['email'];

// Form data
$slot_time = $_POST['slot_time']; // starting time selected
$duration = (int)$_POST['duration']; // in minutes
$soc = (int)$_POST['soc'];
//$charge_type = $_POST['charge_type'];
$charge_type = $_POST['charge_type'] ?? '';
$rate = 0;
$otp = rand(100000, 999999);

// Calculate ending time
$end_time = date('Y-m-d H:i:s', strtotime("$slot_time +$duration minutes"));

// Step 1: Check if selected time slot is available
$check = $conn->prepare("SELECT * FROM bookings WHERE 
    (slot_time <= ? AND DATE_ADD(slot_time, INTERVAL duration MINUTE) > ?)
    OR
    (slot_time < ? AND DATE_ADD(slot_time, INTERVAL duration MINUTE) >= ?)
    OR
    (slot_time >= ? AND DATE_ADD(slot_time, INTERVAL duration MINUTE) <= ?)
ORDER BY slot_time ASC
");
$check->bind_param("ssssss", $slot_time, $slot_time, $end_time, $end_time, $slot_time, $end_time);
$check->execute();
$check_result = $check->get_result();

if ($check_result->num_rows > 0) {
    // Clash detected
    // Find latest end time of clashing bookings
    $latest_end = $slot_time;
    while ($row = $check_result->fetch_assoc()) {
        $row_start = $row['slot_time'];
        $row_duration = $row['duration'];
        $row_end = date('Y-m-d H:i:s', strtotime("$row_start +$row_duration minutes"));

        if ($row_end > $latest_end) {
            $latest_end = $row_end;
        }
    }

    // Suggest next available slot
    $suggested_start = date('Y-m-d H:i:s', strtotime("$latest_end +5 minutes"));
    $suggested_end = date('Y-m-d H:i:s', strtotime("$suggested_start +$duration minutes"));

    // Output full HTML page for clash message
    echo "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Time Slot Clash</title>
        <link rel='stylesheet' href='EV.css'>
    </head>
    <body>
        <div class='container'>
        <h2>⚠️ Booking Conflict!</h2>
        <p>
        Sorry, your selected time slot is unavailable.<br><br>
        <strong>Suggested next available slot:</strong><br>
        Start: <strong>$suggested_start</strong><br>
        End: <strong>$suggested_end</strong><br><br>
        Please try booking again using the suggested time.
        </p>
        <a href='index.php'><button style='margin-top: 10px; padding: 10px 20px; background-color:rgb(128, 28, 19); color: white; border: none; border-radius: 8px; cursor: pointer;'>Go Back</button></a>
        </div>
    </body>
    </html>
    ";
    exit;
}


// Handle low SOC for Solar
if ($charge_type == 'Solar' && $soc <= 20 && !isset($_POST['user_decision'])) {
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <title>Low SOC Warning</title>
        <link rel='stylesheet' href='EV.css'>
        <style>
        .message-block {
    max-width: 600px;
    margin: 50px auto;
    background: #ffe6e6;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    text-align: center;
}

.message-block h2 {
    font-size: 1.8rem;
    color: #b20000;
    margin-bottom: 20px;
}

.message-block p {
    font-size: 1.1rem;
    margin-bottom: 15px;
}

.message-block form button {
    padding: 10px 20px;
    margin: 10px;
    background-color: #0a3d62;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1rem;
}

.message-block form button:hover {
    background-color: #3c6382;
}

/* Responsive for mobile */
@media (max-width: 600px) {
    .message-block {
        width: 90%;
        padding: 20px;
    }
    .message-block h2 {
        font-size: 1.4rem;
    }
    .message-block p {
        font-size: 1rem;
    }
}

        
        
        
        
        </style>
    </head>
    <body>
        <div class='message-block'>
            <h2>⚠️ Low Battery Power</h2>
            <p>There’s not enough power on the battery, change with <strong>AC mains</strong>.</p>
            <p>Do you agree to switch?</p>

            <form method='POST' action='book.php'>
                <input type='hidden' name='soc' value='$soc'>
                <input type='hidden' name='duration' value='$duration'>
                <input type='hidden' name='slot_time' value='$slot_time'>
                

                <button type='submit' name='user_decision' value='agree'>Agree</button>
                <button type='submit' name='user_decision' value='disagree'>Disagree</button>
            </form>
        </div>
    </body>
    </html>";
    exit;
}

// Handle the user's decision
if (isset($_POST['user_decision'])) {
    if ($_POST['user_decision'] === 'agree') {
        $charge_type = 'AC';
    } elseif ($_POST['user_decision'] === 'disagree') {
    // Show goodbye message and exit
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <title>Thank You</title>
        <link rel='stylesheet' href='EV.css'>
        <style>
        .message-block {
            max-width: 600px;
            margin: 50px auto;
            background: #e0ffe0;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            font-family: Arial, sans-serif;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .message-block h2 {
            color: green;
            font-size: 1.8rem;
            margin-bottom: 15px;
        }
        .message-block p {
            font-size: 1.2rem;
            color: #333;
            margin-bottom: 20px;
        }
        .message-block a button {
            padding: 10px 20px;
            background-color: #0a3d62;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
        }
        .message-block a button:hover {
            background-color: #3c6382;
        }
        @media (max-width: 600px) {
            .message-block {
                width: 90%;
                padding: 20px;
            }
            .message-block h2 {
                font-size: 1.4rem;
            }
            .message-block p {
                font-size: 1rem;
            }
        }
        </style>
    </head>
    <body>
        <div class='message-block'>
            <h2>Thank You</h2>
            <p>Thank you for choosing our station.<br>Goodbye, Take Care!</p>
            <a href='index.php'><button>OK</button></a>
        </div>
    </body>
    </html>";
    exit;

    }
}

// Step 2: If no clash, proceed with booking
$rate = ($charge_type == 'Solar') ? 3.00 : 5.58;

// Step 3: Insert booking
$stmt = $conn->prepare("INSERT INTO bookings (user_id, charge_type, slot_time, duration, battery_soc, rate, otp) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("issiids", $user_id, $charge_type, $slot_time, $duration, $soc, $rate, $otp);
$stmt->execute();

// Step 4: Send OTP
sendOTP($email, $otp, $charge_type, $duration, $soc);

// Booking successful - Redirect back to main page (index.php)
header("Location: index.php?success=1");
exit();
