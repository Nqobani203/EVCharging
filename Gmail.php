<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php'; // if using Composer

function sendOTP($email, $otp, $type, $duration, $soc) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'nqobanisikakane03@gmail.com';       // ✅ Your Gmail
        $mail->Password = 'tzja zenq ufcu mtvq';               // ✅ Your App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('nqobanisikakane03@gmail.com', 'EV Charging Station');
        $mail->addAddress($email);

        $mail->Subject = 'Your OTP and Booking Details for EV Charging Access';
        $mail->Body    = "Hi EV User,\n\n"
            . "Your OTP is: $otp\n\n"
            . "🔋 Booking Details:\n"
            . "• Charge Type: $type\n"
            . "• Charging Duration: $duration minutes\n"
            . "• Battery SOC: $soc%\n\n"
            . "Use this OTP to access the station.\n\n"
            . "Regards,\nEV Charging Station Team";

        $mail->send();
    } catch (Exception $e) {
        echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    }
}
?>
