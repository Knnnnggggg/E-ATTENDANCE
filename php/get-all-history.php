<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$host = "127.0.0.1:3307"; 
$user = "root"; 
$pass = ""; 
$db   = "attendance_track"; 

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection failed"]);
    exit;
}

$sql = "SELECT 
            al.id, 
            u.name AS full_name, 
            al.log_date, 
            al.time_in, 
            al.time_out, 
            al.status, 
            al.distance_meter 
          FROM attendance_logs al 
          LEFT JOIN user u ON al.user_id = u.id 
          ORDER BY al.log_date DESC, al.time_in DESC";

$result = $conn->query($sql);
$history = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        if (!empty($row['time_in'])) {
            $row['time_in'] = date("h:i A", strtotime($row['time_in']));
        }
        if (!empty($row['time_out'])) {
            $row['time_out'] = date("h:i A", strtotime($row['time_out']));
        }
        $history[] = $row;
    }
    echo json_encode(["success" => true, "history" => $history]);
} else {
    echo json_encode(["success" => false, "message" => "SQL Error: " . $conn->error]);
}

$conn->close();
?>