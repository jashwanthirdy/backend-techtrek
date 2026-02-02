<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// DB connection
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "app_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "DB connection failed: " . $conn->connect_error]);
    exit;
}
$conn->set_charset('utf8mb4');

// Read body as JSON (fallback to form)
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data) || empty($data)) {
    $data = $_POST;
}

// Inputs
$userId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
$name   = isset($data['name']) ? trim($data['name']) : '';
$email  = isset($data['email']) ? trim($data['email']) : '';
$goal   = isset($data['career_goal']) ? trim($data['career_goal']) : ''; // maps to register.ambition

if ($userId <= 0 || $name === '' || $email === '' || $goal === '') {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "All fields are required: user_id, name, email, career_goal"]);
    $conn->close();
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid email"]);
    $conn->close();
    exit;
}

// Ensure user exists
$stmt = $conn->prepare("SELECT id FROM register WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "User not found"]);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Prevent duplicate email on another account
$stmt = $conn->prepare("SELECT id FROM register WHERE email = ? AND id <> ?");
$stmt->bind_param("si", $email, $userId);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    http_response_code(409);
    echo json_encode(["success" => false, "message" => "Email already in use"]);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Update register
$stmt = $conn->prepare("UPDATE register SET name = ?, email = ?, ambition = ? WHERE id = ?");
$stmt->bind_param("sssi", $name, $email, $goal, $userId);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Update failed"]);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Return updated record
$stmt = $conn->prepare("SELECT id, name, email, ambition FROM register WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode([
    "success" => true,
    "message" => "Profile updated successfully",
    "user" => [
        "id" => (int)$res['id'],
        "name" => $res['name'],
        "email" => $res['email'],
        "ambition" => $res['ambition']
    ]
]);

$conn->close();