<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

$Conn = new mysqli("localhost:3307", "root", "", "attendance_track");

if ($Conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];

$userId    = $_POST['user_id'] ?? $input['user_id'] ?? 0;
$fullName  = $_POST['fullName'] ?? $input['fullName'] ?? '';
$contactNo = $_POST['contactNo'] ?? $input['contactNo'] ?? '';

$userId    = intval($userId);
$fullName  = trim($fullName);
$contactNo = trim($contactNo);

if ($userId === 0 || empty($fullName)) {
    echo json_encode(["success" => false, "message" => "User ID and Name are required."]);
    exit;
}

$newPhotoName = null;
$uploadDir = "../uploads/"; 

if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
               
    $oldPhotoQuery = $Conn->prepare("SELECT photo FROM user WHERE id = ?"); 
    $oldPhotoQuery->bind_param("i", $userId);
    $oldPhotoQuery->execute();
    $result = $oldPhotoQuery->get_result();
    $oldPhotoData = $result->fetch_assoc();

    $fileExt = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $newPhotoName = "profile_" . $userId . "_" . time() . "." . $fileExt;
    
    if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $newPhotoName)) {

        if (!empty($oldPhotoData['photo']) && file_exists($uploadDir . $oldPhotoData['photo'])) {
            unlink($uploadDir . $oldPhotoData['photo']);
        }
    }
}

if ($newPhotoName) {
   
    $sql = "UPDATE user SET name = ?, contact_no = ?, photo = ? WHERE id = ?";
    $stmt = $Conn->prepare($sql);
    $stmt->bind_param("sssi", $fullName, $contactNo, $newPhotoName, $userId);
} else {

    $sql = "UPDATE user SET name = ?, contact_no = ? WHERE id = ?";
    $stmt = $Conn->prepare($sql);
    $stmt->bind_param("ssi", $fullName, $contactNo, $userId);
}

if ($stmt->execute()) {
    echo json_encode([
        "success" => true, 
        "message" => "Profile saved to Database successfully",
        "newPhotoName" => $newPhotoName,
        "contact_no" => $contactNo
    ]);
} else {
    echo json_encode(["success" => false, "message" => "DB Error: " . $stmt->error]);
}

$stmt->close();
$Conn->close();
?>