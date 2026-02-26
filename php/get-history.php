<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *"); 

$userId = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($userId === 0) {
    echo json_encode(["success" => false, "message" => "Invalid User ID"]);
    exit;
}

$Conn = new mysqli("localhost:3307", "root", "", "attendance_track");

if ($Conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$userSql = "SELECT name, contact_no, role, email, photo FROM user WHERE id = ?";
$userStmt = $Conn->prepare($userSql);
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userDetails = $userResult->fetch_assoc();

if (!$userDetails) {
    echo json_encode(["success" => false, "message" => "User record not found"]);
    exit;
}

$logSql = "SELECT id, log_date, time_in, time_out, status, distance_meter 
           FROM attendance_logs 
           WHERE user_id = ? 
           ORDER BY log_date DESC, time_in DESC LIMIT 20";

$logStmt = $Conn->prepare($logSql);
$history = [];

if ($logStmt) {
    $logStmt->bind_param("i", $userId);
    $logStmt->execute();
    $logResult = $logStmt->get_result();

    while ($row = $logResult->fetch_assoc()) {
        if ($row['distance_meter'] !== null) {
            $row['distance_meter'] = round($row['distance_meter'], 2);
        }
        $history[] = $row;
    }
}

echo json_encode([
    "success" => true,
    "name" => $userDetails['name'],
    "contact_no" => $userDetails['contact_no'],
    "role_name" => ($userDetails['role'] == 1 ? "Admin" : "Worker"),
    "email" => $userDetails['email'],
    "photo" => $userDetails['photo'] ? $userDetails['photo'] : 'default.png',
    "history" => $history
]);

$userStmt->close();
if ($logStmt) $logStmt->close();
$Conn->close();
?>