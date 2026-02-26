<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$host = "localhost";
$user = "root";
$pass = "";
$db   = "your_database_name";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection failed"]);
    exit;
}

$sql = "SELECT pinnedLat, pinnedLng FROM locations ORDER BY id DESC LIMIT 1";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode([
        "success" => true,
        "pinnedLat" => $row['pinnedLat'],
        "pinnedLng" => $row['pinnedLng']
    ]);
} else {

    echo json_encode([
        "success" => false, 
        "message" => "No location found in database"
    ]);
}

$conn->close();
?>