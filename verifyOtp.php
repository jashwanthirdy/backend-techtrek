<?php
// Always return JSON
ob_clean();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");

// Debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// DB connection
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "app_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed: " . $conn->connect_error]);
    exit;
}

// Get request body
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

// Validate input
$email = $data['email'] ?? '';
$otp   = $data['otp'] ?? '';

if (empty($email) || empty($otp)) {
    echo json_encode(["status" => "error", "message" => "Email and OTP required"]);
    exit;
}

// Fetch OTP from DB
$stmt = $conn->prepare("SELECT otp, otp_expiry FROM register WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($dbOtp, $dbExpiry);
$stmt->fetch();
$stmt->close();

// Check if OTP exists
if (!$dbOtp) {
    echo json_encode(["status" => "error", "message" => "No OTP found, please request again"]);
    exit;
}

// Verify OTP and expiry
if ($otp === $dbOtp && strtotime($dbExpiry) > time()) {
    // ✅ Success
    echo json_encode(["status" => "success", "message" => "OTP verified successfully"]);

    // Optional: clear OTP after success
    $clear = $conn->prepare("UPDATE register SET otp = NULL, otp_expiry = NULL WHERE email = ?");
    $clear->bind_param("s", $email);
    $clear->execute();
    $clear->close();
} else {
    echo json_encode(["status" => "error", "message" => "Invalid or expired OTP"]);
}

$conn->close();
exit;
