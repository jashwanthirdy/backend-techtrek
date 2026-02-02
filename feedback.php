<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // tighten in prod
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// For preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
	echo json_encode(["success" => true, "message" => "OK"]);
	exit;
}

// Enable errors while debugging (remove in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// DB connection (use 127.0.0.1 to avoid some Windows DNS/socket issues)
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "app_db";

$conn = @new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
	http_response_code(500);
	echo json_encode(["success" => false, "message" => "Connection failed: " . $conn->connect_error]);
	exit;
}
$conn->set_charset('utf8mb4');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(["success" => false, "message" => "Method not allowed. Use POST."]);
	$conn->close();
	exit;
}

// Read JSON; fallback to form data if content-type not JSON
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!is_array($data) || empty($data)) {
	$data = $_POST; // fallback
}

// Extract fields
$name     = isset($data['user_name']) ? trim($data['user_name']) : '';
$email    = isset($data['user_email']) ? trim($data['user_email']) : '';
$feedback = isset($data['feedback_text']) ? trim($data['feedback_text']) : '';

if ($name === '' || $email === '' || $feedback === '') {
	http_response_code(400);
	echo json_encode(["success" => false, "message" => "All fields are required"]);
	$conn->close();
	exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
	http_response_code(400);
	echo json_encode(["success" => false, "message" => "Invalid email"]);
	$conn->close();
	exit;
}

// Insert
$stmt = $conn->prepare("INSERT INTO feedback (user_name, user_email, feedback_text) VALUES (?, ?, ?)");
if (!$stmt) {
	http_response_code(500);
	echo json_encode(["success" => false, "message" => "Prepare failed"]);
	$conn->close();
	exit;
}
$stmt->bind_param("sss", $name, $email, $feedback);
$ok = $stmt->execute();

if ($ok) {
	echo json_encode([
		"success" => true,
		"message" => "Feedback submitted successfully",
		"feedback_id" => $stmt->insert_id
	]);
} else {
	http_response_code(500);
	echo json_encode(["success" => false, "message" => "Failed to submit feedback"]);
}

$stmt->close();
$conn->close();