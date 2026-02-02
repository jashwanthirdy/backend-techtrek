<?php
// career_suggestion.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$apiKey = "AIzaSyCeRt59i_Z-1-spamj-MYxn8-GHnMITPJA"; // keep server-side only

$mysqli = new mysqli("localhost", "root", "", "app_db");
if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(["ok"=>false, "error"=>"DB connect failed"]);
    exit;
}
$mysqli->set_charset("utf8mb4");

// Read POST
$cal               = $_POST["cal"]               ?? "";
$prelang           = $_POST["prelang"]           ?? "";
$subpre            = $_POST["subpre"]            ?? "";
$difficultSubjects = $_POST["difficultSubjects"] ?? "";
$workpre           = $_POST["workpre"]           ?? "";
$Dream             = $_POST["Dream"]             ?? "";
$doi               = $_POST["doi"]               ?? "";
$studydur          = $_POST["studydur"]          ?? "";
$pcr               = $_POST["pcr"]               ?? "";
$otee              = $_POST["otee"]              ?? "";
$techcomfrot       = $_POST["techcomfrot"]       ?? "";
$prelearn          = $_POST["prelearn"]          ?? "";
$futureinsights    = $_POST["futureinsights"]    ?? "";
$email             = $_POST["email"]             ?? "";

// Resolve user_id (optional)
$user_id = null;
if ($email !== "") {
    if ($stmtU = $mysqli->prepare("SELECT id FROM register WHERE email=? LIMIT 1")) {
        $stmtU->bind_param("s", $email);
        $stmtU->execute();
        $stmtU->bind_result($uid);
        if ($stmtU->fetch()) { $user_id = $uid; }
        $stmtU->close();
    }
}

// Insert row (15 cols)
$ai_report = null;
$stmt = $mysqli->prepare("
    INSERT INTO career_suggestion
    (cal, prelang, subpre, difficultSubjects, workpre, Dream, doi, studydur, pcr, otee, techcomfrot, prelearn, futureinsights, user_id, ai_report)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(["ok"=>false, "error"=>"Prepare failed: ".$mysqli->error]);
    exit;
}
$stmt->bind_param(
    "sssssssssssssis",
    $cal, $prelang, $subpre, $difficultSubjects, $workpre, $Dream, $doi, $studydur, $pcr, $otee, $techcomfrot, $prelearn, $futureinsights,
    $user_id, $ai_report
);
if (!$stmt->execute()) {
    http_response_code(400);
    echo json_encode(["ok"=>false, "error"=>"Insert failed: ".$stmt->error]);
    $stmt->close();
    exit;
}
$insertId = $stmt->insert_id;
$stmt->close();

// Build prompt
$prompt = "You are a career guidance assistant. Create a concise, personalized career report for a student based on the following inputs.

Basic Profile:
- Academic Level: {$cal}
- Preferred Languages: {$prelang}

Subject Preferences:
- Enjoyed Subjects: {$subpre}
- Difficult Subjects: {$difficultSubjects}
- Work Preferences: {$workpre}

Career Interests:
- Dream Careers: {$Dream}
- Domains of Interest: {$doi}
- Study Duration: {$studydur}
- Career Approach: {$pcr}
- Open to Entrance Exams: {$otee}

Learning Style:
- Tech Comfort: {$techcomfrot}
- Preferred Learning Methods: {$prelearn}

Future Insights requested:
- {$futureinsights}

Please respond with:
1) 2-3 likely career paths with reasoning mapped to their inputs
2) Recommended next steps for the next 6–12 months
3) Suggested skills/certifications and entrance exams (if relevant)
4) Colleges/vocational options (India context where possible)
Keep it under 350 words, simple language, bullet points.";

// Helpers
function http_post_json($url, $payload, $timeout = 30) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ["Content-Type: application/json"],
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => $timeout,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$resp, $err, $code];
}

function extract_text($data) {
    $text = "";
    if (!empty($data["candidates"])) {
        foreach ($data["candidates"] as $cand) {
            if (!empty($cand["content"]["parts"])) {
                foreach ($cand["content"]["parts"] as $p) {
                    if (!empty($p["text"])) { $text .= $p["text"]; }
                }
            }
            if ($text !== "") break;
        }
    }
    return trim($text);
}

function list_models($apiKey, $ver = "v1") {
    $url = "https://generativelanguage.googleapis.com/{$ver}/models?key={$apiKey}";
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($err || $code !== 200) return [];
    $data = json_decode($resp, true);
    return $data["models"] ?? [];
}

// Try requested and fallback models
$report = "";
$ai_error = "";
$ai_raw = "";

// Your requested model first
$candidateModels = [
    "gemma-3-4b-it",
    "gemini-1.5-flash-latest",
    "gemini-1.5-flash"
];
$versions = ["v1", "v1beta"];

$reqBody = [
    "contents" => [[ "role" => "user", "parts" => [["text" => $prompt]] ]],
    "generationConfig" => [ "temperature"=>0.7, "topP"=>0.95, "maxOutputTokens"=>800 ]
];

// 1) Try static candidates
foreach ($versions as $ver) {
    foreach ($candidateModels as $model) {
        $url = "https://generativelanguage.googleapis.com/{$ver}/models/{$model}:generateContent?key={$apiKey}";
        list($resp, $err, $code) = http_post_json($url, $reqBody);
        if ($err) { $ai_error = "curl_error: $err {$ver}/{$model}"; continue; }
        if ($code !== 200) { $ai_error = "http_{$code} {$ver}/{$model}"; $ai_raw = $resp; continue; }
        $data = json_decode($resp, true);
        $text = extract_text($data);
        if ($text !== "") { $report = $text; break 2; }
        $ai_error = "empty_candidates {$ver}/{$model}";
        $ai_raw = $resp;
    }
}

// 2) If still empty, auto-discover a working model via ListModels and retry
if ($report === "") {
    foreach ($versions as $ver) {
        $models = list_models($apiKey, $ver);
        if (!empty($models)) {
            // Prefer models that include 'flash' or 'gemma' and support generateContent
            usort($models, function($a, $b) {
                $sa = stripos($a['name'] ?? '', 'flash') !== false ? 0 : (stripos($a['name'] ?? '', 'gemma') !== false ? 1 : 2);
                $sb = stripos($b['name'] ?? '', 'flash') !== false ? 0 : (stripos($b['name'] ?? '', 'gemma') !== false ? 1 : 2);
                return $sa <=> $sb;
            });
            foreach ($models as $m) {
                $name = $m['name'] ?? '';
                if ($name === '') continue;
                // Many names are like "models/gemini-1.5-flash-latest"
                $parts = explode('/', $name);
                $short = end($parts);
                $url = "https://generativelanguage.googleapis.com/{$ver}/models/{$short}:generateContent?key={$apiKey}";
                list($resp, $err, $code) = http_post_json($url, $reqBody);
                if ($err) { $ai_error = "curl_error: $err {$ver}/{$short}"; continue; }
                if ($code !== 200) { $ai_error = "http_{$code} {$ver}/{$short}"; $ai_raw = $resp; continue; }
                $data = json_decode($resp, true);
                $text = extract_text($data);
                if ($text !== "") { $report = $text; break 2; }
                $ai_error = "empty_candidates {$ver}/{$short}";
                $ai_raw = $resp;
            }
        }
    }
}

// Update ai_report
$stmt2 = $mysqli->prepare("UPDATE career_suggestion SET ai_report=? WHERE id=?");
$stmt2->bind_param("si", $report, $insertId);
$stmt2->execute();
$stmt2->close();

// Return
$out = ["ok"=>true, "id"=>$insertId, "report"=>$report];
if ($report === "") { $out["ai_error"] = $ai_error; $out["ai_error_body"] = $ai_raw; }
echo json_encode($out, JSON_UNESCAPED_UNICODE);