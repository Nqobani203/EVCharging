<?php
$conn = new mysqli("localhost", "root", "", "ev_charging");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>