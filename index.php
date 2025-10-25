<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$soc_result = $conn->query("SELECT soc FROM global_soc LIMIT 1");
$global_soc = ($soc_result->num_rows > 0) ? $soc_result->fetch_assoc()['soc'] : 'Not Set';
if (isset($_GET['success'])) {
    echo "<p style='color: green; text-align: center;'>✅ Booking successful! OTP sent to your email.</p>";
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>EV Booking</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="EV.css">
</head>

<body>
    <div class="welcome-message">
        <h2>Welcome <?php echo $_SESSION['name']; ?> | <a href="logout.php" class="logout-link">Logout</a></h2>
    </div>

    <div class="container">
        <form action="book.php" method="post">
            <label for="slot_time">Slot Time:</label>
            <input type="datetime-local" id="slot_time" name="slot_time" required>

            <label for="duration">Duration (in minutes):</label>
            <input type="number" id="duration" name="duration" required>

            <!--label for="soc">Battery SOC (%):</label>
            <input type="number" name="soc" id="soc" value="<?php echo htmlspecialchars($user['soc']); ?>" readonly-->

            <label for="soc">Battery SOC (%):</label>
            <input type="number" name="soc" id="soc" value="<?php echo htmlspecialchars($global_soc); ?>" readonly>


            <label for="charge_type">Charging Type:</label>
            <select id="charge_type" name="charge_type" required>
                <option value="Solar">Solar</option>
                <option value="AC">AC Mains</option>
            </select>

            <input type="submit" value="Book Slot">
        </form>
    </div>
</body>

</html>