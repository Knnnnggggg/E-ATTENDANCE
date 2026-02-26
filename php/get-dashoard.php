<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$userId = $_GET['user_id'] ?? $_GET['userId'] ?? $_GET['id'] ?? 0;
$userId = intval($userId);

if ($userId === 0) {
    echo json_encode(["success" => false, "message" => "Invalid or missing User ID"]);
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
    echo json_encode(["success" => false, "message" => "User account not found"]);
    exit;
}

$logSql = "SELECT id, log_date, time_in, time_out, status, distance_meter 
           FROM attendance_logs 
           WHERE user_id = ? 
           ORDER BY log_date DESC, id DESC LIMIT 20";

$logStmt = $Conn->prepare($logSql);
$history = [];

if ($logStmt) {
    $logStmt->bind_param("i", $userId);
    $logStmt->execute();
    $logResult = $logStmt->get_result();

    while ($row = $logResult->fetch_assoc()) {
        $row['id'] = intval($row['id']);
        $row['distance_meter'] = ($row['distance_meter'] !== null) ? round(floatval($row['distance_meter']), 2) : 0;
        $history[] = $row;
    }
}

echo json_encode([
    "success" => true,
    "user" => [
        "id"          => $userId,
        "name"        => $userDetails['name'],
        "contact_no" => $userDetails['contact_no'] ?? '',
        "email"       => $userDetails['email'],
        "role_name"   => ($userDetails['role'] == 1 ? "Admin" : "Worker"),
        "role"        => intval($userDetails['role']),

        "photo"       => (!empty($userDetails['photo'])) ? $userDetails['photo'] : 'default.png'
    ],
    "history" => $history
]);

$userStmt->close();
if ($logStmt) $logStmt->close();
$Conn->close();
?>