<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

// ✅ API details
$apiKey = "AIzaSyCeRt59i_Z-1-spamj-MYxn8-GHnMITPJA"; 
$model  = "gemma-3-4b-it";

// ✅ Read input and sanitize
$input = json_decode(file_get_contents("php://input"), true);
$userMessage = trim($input['message'] ?? '');

if (!$userMessage) {
    echo json_encode(["status"=>"error","message"=>"Message is required"]);
    exit;
}

// ✅ Optional: limit message length to 500 chars
$userMessage = mb_substr($userMessage, 0, 500, "UTF-8");

// 🔹 Improved prompt to reduce empty replies
$prompt = "You are an expert career guide. Answer briefly and clearly in 1-2 sentences. Question: " . $userMessage;

// ✅ Prepare API request
$url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
$data = ["contents"=>[["parts"=>[["text"=>$prompt]]]]];

// 🔹 Initialize cURL
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_TIMEOUT => 15, // 15 seconds timeout
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
curl_close($ch);

// ✅ Handle network errors
if ($curlError) {
    echo json_encode(["status"=>"error","message"=>"Network error: $curlError"]);
    exit;
}

// ✅ Decode API response safely
$res = json_decode($response, true);
$text = $res["candidates"][0]["content"]["parts"][0]["text"] ?? "";

// 🔹 If the API returns empty, provide a fallback
if (empty(trim($text))) {
    $text = "Sorry, I couldn't generate a response. Please try rephrasing your question.";
}

// 🧹 Clean unwanted markdown and extra spaces
$cleaned = preg_replace('/[*#`]/', '', $text);   
$cleaned = preg_replace('/\d+\./', '', $cleaned);
$cleaned = preg_replace('/\s+/', ' ', $cleaned);

// ✅ Split into sentences for chat effect
$messages = preg_split('/(\. |\n)/', $cleaned, -1, PREG_SPLIT_NO_EMPTY);

// ✅ Return JSON
echo json_encode(
    ["status"=>"success","messages"=>$messages],
    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);
?>
