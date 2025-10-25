<?php
function sendOTP($email, $otp) {
    // Dummy placeholder for mail sending
    file_put_contents("otp_log.txt", "To: $email, OTP: $otp\n", FILE_APPEND);
}
?>