<?php
include("db_connection.php");
header("Content-Type: application/json");

// Get POST data
$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email']);
$newPassword = trim($data['password']);

if (!$email || !$newPassword) {
    echo json_encode(["status" => "error", "message" => "Missing parameters"]);
    exit;
}

// Hash the new password
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

// Update password
$updateQuery = "UPDATE register SET password=? WHERE email=?";
$stmt = $conn->prepare($updateQuery);
$stmt->bind_param("ss", $hashedPassword, $email);

if ($stmt->execute()) {
    // Fetch user info after update
    $fetchQuery = "SELECT id, name, email FROM register WHERE email=?";
    $fetchStmt = $conn->prepare($fetchQuery);
    $fetchStmt->bind_param("s", $email);
    $fetchStmt->execute();
    $result = $fetchStmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        echo json_encode([
            "status" => "success",
            "message" => "Password reset successful",
            "user" => $user
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "User not found after password update"
        ]);
    }
    $fetchStmt->close();
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to update password"
    ]);
}
$stmt->close();
$conn->close();
?>
