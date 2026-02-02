<?php
header("Content-Type: application/json");
include("db_connection.php");

$apikey = "AIzaSyCeRt59i_Z-1-spamj-MYxn8-GHnMITPJA";
$ai_report = "";

// Collect user inputs
$user_id        = $_POST['user_id'] ?? '';
$dream          = $_POST['Dream'] ?? '';
$domains        = $_POST['doi'] ?? '';
$prelearn       = $_POST['prelearn'] ?? '';
$techcomfort    = $_POST['techcomfrot'] ?? '';
$futureinsights = $_POST['futureinsights'] ?? '';

// AI Prompt
$prompt = "Suggest top 3 careers based on these details:
Dream Careers: $dream
Domains of Interest: $domains
Preferred Learning: $prelearn
Tech Comfort: $techcomfort
Future Insights: $futureinsights";

// Correct payload
$data = [
    "contents" => [
        [
            "mime_type" => "text/plain",
            "text" => $prompt
        ]
    ]
];

// Use cURL for better error handling
$ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=$apikey");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($data),
]);
$response = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($response && !$err) {
    $decoded = json_decode($response, true);
    if (isset($decoded['candidates'][0]['content'][0]['text'])) {
        $ai_report = $decoded['candidates'][0]['content'][0]['text'];
    }
}

// Insert into DB (adjust columns to match your table)
$sql = "INSERT INTO career_suggestion (user_id, Dream, doi, prelearn, techcomfrot, futureinsights, ai_report)
        VALUES ('$user_id', '$dream', '$domains', '$prelearn', '$techcomfort', '$futureinsights', '".mysqli_real_escape_string($conn, $ai_report)."')";
mysqli_query($conn, $sql);

echo json_encode([
    "success" => true,
    "message" => "Career suggestion saved successfully",
    "ai_report" => $ai_report
]);
?>
