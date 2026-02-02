<?php
// --------------------------------------------------
// DEBUG TEST - REMOVE AFTER CONFIRMING
// --------------------------------------------------


// --------------------------------------------------
// If you see the above JSON in Postman, then PHP works
// Remove the 2 lines above and use the real code below
// --------------------------------------------------

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

// Import PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

// Database connection
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "app_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode([
        "status" => "error",
        "message" => "DB Connection failed: " . $conn->connect_error
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rawData = file_get_contents("php://input");
    $data = json_decode($rawData, true);

    // Log request for debugging
    file_put_contents(__DIR__ . "/debug.log", "RAW: " . $rawData . "\nDecoded: " . print_r($data, true) . "\n", FILE_APPEND);

    $email = $data['email'] ?? ($_POST['email'] ?? '');

    if (empty($email)) {
        echo json_encode(["status" => "error", "message" => "Email is required"]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status" => "error", "message" => "Invalid email format"]);
        exit;
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM register WHERE email = ?");
    if (!$stmt) {
        echo json_encode(["status" => "error", "message" => "SQL error: " . $conn->error]);
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "User with this email does not exist"]);
        $stmt->close();
        $conn->close();
        exit;
    }
    $stmt->close();

    // Generate OTP
  // Generate OTP
$otp = rand(1000, 9999);
$expiry = date("Y-m-d H:i:s", strtotime("+5 minutes")); // OTP valid 5 min

// Save OTP in DB
$update = $conn->prepare("UPDATE register SET otp = ?, otp_expiry = ? WHERE email = ?");
$update->bind_param("sss", $otp, $expiry, $email);
$update->execute();
$update->close();


    // Send email using PHPMailer
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'jashwanthireddy004@gmail.com';  // your gmail
        $mail->Password = 'gteekbhbgmrogicp';              // your Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('jashwanthireddy004@gmail.com', 'Study guide');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Your OTP for TechaTrek';
        $mail->Body    = "<p>Your OTP is <strong>$otp</strong></p>";

        $mail->send();

        echo json_encode([
            "status" => "success",
            "message" => "OTP sent successfully",
            "otp" => (string)$otp   // ⚠️ only for testing, remove later
        ]);
    } catch (Exception $e) {
        echo json_encode([
            "status" => "error",
            "message" => "Mailer Error: {$mail->ErrorInfo}"
        ]);
    }

    $conn->close();
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
}
