<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$InputData = json_decode(file_get_contents('php://input'));

if (!$InputData || !isset($InputData->email) || !isset($InputData->password)) {
    echo json_encode(["success" => false, "message" => "Invalid input data"]);
    exit;
}

$email = $InputData->email;
$password = $InputData->password;

$Conn = new mysqli("localhost:3307", "root", "", "attendance_track");

if ($Conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$stmt = $Conn->prepare("SELECT id, role, name, contact_no, photo FROM user WHERE email = ? AND password = ?");
$stmt->bind_param("ss", $email, $password);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();

    echo json_encode([
        "success" => true,
        "user_id"    => $row['id'],
        "role"       => $row['role'],
        "name"       => $row['name'],
        "contact_no" => $row['contact_no'], 
        "photo"      => $row['photo']      
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Invalid credentials"]);
}

$stmt->close();
$Conn->close();
?>