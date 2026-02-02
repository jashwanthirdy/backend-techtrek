<?php
header('Content-Type: application/json');
include("db_connection.php");

// disable PHP warnings in JSON response
error_reporting(0);
ini_set('display_errors', 0);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (!empty($data->name) && !empty($data->email) && !empty($data->password) && !empty($data->ambition)) {
        $name     = trim($data->name);
        $email    = trim($data->email);
        $password = password_hash($data->password, PASSWORD_BCRYPT);
        $ambition = trim($data->ambition);

        $check = $conn->prepare("SELECT id FROM register WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            echo json_encode(["success" => false, "message" => "Email already registered"]);
        } else {
            $stmt = $conn->prepare("INSERT INTO register (name, email, password, ambition) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $password, $ambition);

            if ($stmt->execute()) {
                echo json_encode([
                    "success" => true,
                    "message" => "Registration successful",
                    "user_id" => $stmt->insert_id
                ]);
            } else {
                echo json_encode(["success" => false, "message" => "Registration failed"]);
            }
            $stmt->close();
        }
        $check->close();
    } else {
        echo json_encode(["success" => false, "message" => "All fields are required"]);
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"]);
}
?>