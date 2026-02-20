<?php
$json = file_get_contents("php://input");
$data = json_decode($json, true);

$merchantTransId = $data["merchantTransId"];
$status = $data["acquirementStatus"]; // SUCCESS or FAILED

// Database config - Production
$isLocal = ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false || strpos($_SERVER['HTTP_HOST'], '.local') !== false);

if ($isLocal) {
  // Local development config
  $host = "127.0.0.1:4306";
  $user = "root";
  $pass = "";
  $dbname = "donations_db";
} else {
  // Production config
  $host = "127.0.0.1:3306";
  $user = "u865638873_donation";
  $pass = "4NFQYL;sQ";
  $dbname = "u865638873_donation";
}

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    error_log("Webhook DB Error: " . $conn->connect_error);
    http_response_code(500);
    echo "Database connection failed";
    exit;
}

// Use prepared statements to prevent SQL injection
if ($status == "SUCCESS") {
    $update = $conn->prepare("UPDATE donations SET status='paid' WHERE merchantTransId=?");
} else {
    $update = $conn->prepare("UPDATE donations SET status='failed' WHERE merchantTransId=?");
}

if ($update) {
    $update->bind_param("s", $merchantTransId);
    $update->execute();
    $update->close();
} else {
    error_log("Webhook Prepare Error: " . $conn->error);
}

file_put_contents("webhook_log.txt", $json . PHP_EOL, FILE_APPEND);
