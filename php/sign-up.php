<?php
header("Content-Type: application/json");
$InputData = json_decode(file_get_contents('php://input'));

if (!$InputData) {
    echo json_encode(["success" => false, "message" => "No data received"]);
    exit;
}

$fullName = $InputData->fullName;
$email = $InputData->email;
$password = $InputData->password;

$Conn = new mysqli("localhost:3307", "user1", "admin@gmail.com", "attendance_track");

if ($Conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection error"]);
    exit;
}

$check = $Conn->query("SELECT email FROM user WHERE email = '$email'");
if ($check->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Email already registered"]);
} else {

    $sql = "INSERT INTO user (name, email, password, role) VALUES ('$fullName', '$email', '$password', 'worker')";
    if ($Conn->query($sql)) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "message" => "Database error"]);
    }
}
$Conn->close();
?>