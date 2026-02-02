<?php
session_start();  // start session
header('Content-Type: application/json');
include("db_connection.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (!empty($data->email) && !empty($data->password)) {
        $email    = trim($data->email);
        $password = $data->password;

        $stmt = $conn->prepare("SELECT id, name, password FROM register WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($userId, $name, $hashedPassword);
            $stmt->fetch();

            if (password_verify($password, $hashedPassword)) {
                // Save session
                $_SESSION['user_id'] = $userId;
                $_SESSION['email']   = $email;
                $_SESSION['name']    = $name;

                // Optionally insert into login history table
                $insert = $conn->prepare("INSERT INTO login (email, password) VALUES (?, ?)");
                $insert->bind_param("ss", $email, $hashedPassword);
                $insert->execute();
                $insert->close();

                echo json_encode([
                    "success" => true,
                    "message" => "Login successful",
                    "user_id" => $userId,
                    "name"    => $name,
                    "email"   => $email
                ]);
            } else {
                echo json_encode(["success" => false, "message" => "Incorrect password"]);
            }
        } else {
            echo json_encode(["success" => false, "message" => "User not found"]);
        }
        $stmt->close();
    } else {
        echo json_encode(["success" => false, "message" => "Email and password are required"]);
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"]);
}
?>
