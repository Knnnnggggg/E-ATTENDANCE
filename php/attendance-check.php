<?php
header("Content-Type: application/json");

$InputData = json_decode(file_get_contents('php://input'));

if (!$InputData || !isset($InputData->userLat) || !isset($InputData->userLng) || !isset($InputData->user_id)) {
    echo json_encode(["success" => false, "message" => "Location data or User ID missing."]);
    exit;
}

$userLat = $InputData->userLat;
$userLng = $InputData->userLng;
$userId  = $InputData->user_id;

$Conn = new mysqli("localhost:3307", "user1", "admin@gmail.com", "attendance_track");

if ($Conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$result = $Conn->query("SELECT pinnedLat, pinnedLng, radius_meters FROM pinnedlocations LIMIT 1");
$work = $result->fetch_assoc();

if (!$work) {
    echo json_encode(["success" => false, "message" => "No work location set."]);
    exit;
}

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371000; 
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    return $earth_radius * (2 * atan2(sqrt($a), sqrt(1-$a)));
}

$distance = calculateDistance($userLat, $userLng, $work['pinnedLat'], $work['pinnedLng']);
$radiusLimit = $work['radius_meters']; 

if ($distance <= $radiusLimit) {

    $checkStmt = $Conn->prepare("SELECT id, time_in, time_out FROM attendance_logs WHERE user_id = ? AND log_date = CURDATE()");
    $checkStmt->bind_param("i", $userId);
    $checkStmt->execute();
    $existingRecord = $checkStmt->get_result()->fetch_assoc();

    if (!$existingRecord) {

        $stmt = $Conn->prepare("INSERT INTO attendance_logs (user_id, log_date, time_in, status, auth_lat, auth_lng, distance_meter) VALUES (?, CURDATE(), NOW(), 'Present', ?, ?, ?)");

        $stmt->bind_param("iddd", $userId, $userLat, $userLng, $distance);
        $message = "Clock-in successful!";
    } elseif ($existingRecord['time_out'] === NULL) {

        $stmt = $Conn->prepare("UPDATE attendance_logs SET time_out = NOW(), auth_lat = ?, auth_lng = ?, distance_meter = ? WHERE id = ?");

        $stmt->bind_param("dddi", $userLat, $userLng, $distance, $existingRecord['id']);
        $message = "Clock-out successful! Have a great evening.";
    } else {
        echo json_encode(["success" => false, "message" => "You have already clocked out for today."]);
        exit;
    }

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true, 
            "message" => $message,
            "distance" => round($distance, 2) . "m"
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
    }
} else {
    $diff = round($distance - $radiusLimit, 2);
    echo json_encode([
        "success" => false, 
        "message" => "Access Denied. You are $diff meters outside the zone."
    ]);
}

$Conn->close();
?>