<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// 1️⃣ Get JSON data from request body
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode([
        "success" => false,
        "message" => "No data received"
    ]);
    exit;
}

// 2️⃣ Convert received data to a prompt string for Gemini
$prompt = "Generate a detailed career guidance report based on the following student data:\n" . json_encode($data, JSON_PRETTY_PRINT);

// 3️⃣ Gemini API settings
$apiKey = "AIzaSyCeRt59i_Z-1-spamj-MYxn8-GHnMITPJA"; 
$model  = "gemma-3-4b-it"; 
$url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

// 4️⃣ Prepare payload
$payload = [
    "prompt" => $prompt,
    "temperature" => 0.7,
    "max_output_tokens" => 500
];

// 5️⃣ Send request to Gemini API using cURL
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);

if(curl_errno($ch)){
    echo json_encode([
        "success" => false,
        "message" => "cURL error: " . curl_error($ch)
    ]);
    curl_close($ch);
    exit;
}
curl_close($ch);

// 6️⃣ Parse Gemini response
$result = json_decode($response, true);
$report = $result['candidates'][0]['content'] ?? 'No report generated.';

// 7️⃣ Return the report
echo json_encode([
    "success" => true,
    "report" => $report
]);
?>
