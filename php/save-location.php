<?php
header("Content-Type: application/json");
$InputData = json_decode(file_get_contents('php://input'));

if (!$InputData || !isset($InputData->pinnedLat) || !isset($InputData->pinnedLng)) {
    echo json_encode(["success" => false, "message" => "Invalid location data received"]);
    exit;
}

$pinnedLat = $InputData->pinnedLat;
$pinnedLng = $InputData->pinnedLng;

$Conn = new mysqli("localhost:3307", "user1", "admin@gmail.com", "attendance_track");

if ($Conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$check = $Conn->query("SELECT id FROM PinnedLocations LIMIT 1");

if ($check && $check->num_rows > 0) {

    $row = $check->fetch_assoc();
    $id = $row['id'];
    $stmt = $Conn->prepare("UPDATE PinnedLocations SET pinnedLat = ?, pinnedLng = ? WHERE id = ?");
    $stmt->bind_param("ddi", $pinnedLat, $pinnedLng, $id);
} else {

    $stmt = $Conn->prepare("INSERT INTO PinnedLocations (pinnedLat, pinnedLng) VALUES (?, ?)");
    $stmt->bind_param("dd", $pinnedLat, $pinnedLng);
}

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Work location updated successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to save to database"]);
}

$stmt->close();
$Conn->close();
?>