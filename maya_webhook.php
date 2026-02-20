<?php
/**
 * Maya Checkout Webhook Handler (Production)
 * Accepts POST JSON from Maya, logs payload, processes PAYMENT_SUCCESS.
 * Register URL in Maya Dashboard: https://matthewshomefoundation.org/maya_webhook.php
 */

// ============ CONFIGURATION ============
$isLocal = ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false || strpos($_SERVER['HTTP_HOST'], '.local') !== false);

if ($isLocal) {
  $host = "127.0.0.1:4306";
  $user = "root";
  $pass = "";
  $dbname = "donations_db";
} else {
  $host = "127.0.0.1:3306";
  $user = "u865638873_donation";
  $pass = "4NFQYL;sQ";
  $dbname = "u865638873_donation";
}

// Optional: Maya webhook signature secret for verification (commented if not available)
// define('MAYA_WEBHOOK_SECRET', 'your_webhook_secret_from_maya_dashboard');

header('Content-Type: application/json; charset=utf-8');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
  exit;
}

// Read raw body
$rawBody = file_get_contents('php://input');
if ($rawBody === false || $rawBody === '') {
  http_response_code(400);
  echo json_encode(['status' => 'received', 'message' => 'Empty body']);
  exit;
}

// Decode JSON safely
$payload = json_decode($rawBody, true);
if (json_last_error() !== JSON_ERROR_NONE) {
  error_log('Maya webhook: Invalid JSON - ' . json_last_error_msg());
  http_response_code(400);
  echo json_encode(['status' => 'error', 'message' => 'Invalid JSON']);
  exit;
}

// Determine event type from payload (Maya sends paymentStatus or status)
$eventType = $payload['paymentStatus'] ?? $payload['status'] ?? $payload['event'] ?? '';
$requestRef = trim($payload['requestReferenceNumber'] ?? '');

// Connect to database
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
  error_log('Maya webhook: DB connection failed - ' . $conn->connect_error);
  http_response_code(500);
  echo json_encode(['status' => 'error', 'message' => 'Server error']);
  exit;
}

$conn->set_charset('utf8mb4');

// Ensure webhook_logs table exists
$conn->query("
  CREATE TABLE IF NOT EXISTS webhook_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(100),
    reference_number VARCHAR(255),
    payload LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// Log every webhook (idempotency: log before processing)
$logStmt = $conn->prepare("INSERT INTO webhook_logs (event_type, reference_number, payload) VALUES (?, ?, ?)");
if ($logStmt) {
  $logStmt->bind_param('sss', $eventType, $requestRef, $rawBody);
  $logStmt->execute();
  $logStmt->close();
}

// Optional: verify webhook signature (placeholder - enable when secret is configured)
// if (defined('MAYA_WEBHOOK_SECRET')) {
//   $sig = $_SERVER['HTTP_X_MAYA_SIGNATURE'] ?? '';
//   $expected = hash_hmac('sha256', $rawBody, MAYA_WEBHOOK_SECRET);
//   if (!hash_equals($expected, $sig)) {
//     error_log('Maya webhook: Signature verification failed');
//     http_response_code(401);
//     echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
//     exit;
//   }
// }

// Only process CHECKOUT_PAYMENT_SUCCESS / PAYMENT_SUCCESS / CHECKOUT_SUCCESS
$successEvents = ['CHECKOUT_PAYMENT_SUCCESS', 'PAYMENT_SUCCESS', 'CHECKOUT_SUCCESS'];
if (!in_array($eventType, $successEvents, true)) {
  http_response_code(200);
  echo json_encode(['status' => 'received']);
  exit;
}

if ($requestRef === '') {
  error_log('Maya webhook: PAYMENT_SUCCESS received but requestReferenceNumber is empty');
  http_response_code(200);
  echo json_encode(['status' => 'received']);
  exit;
}

// Idempotent update: only set status='paid' if currently 'pending'
$stmt = $conn->prepare("
  UPDATE donations
  SET status = 'paid'
  WHERE merchantTransId = ? AND status = 'pending'
");
if (!$stmt) {
  error_log('Maya webhook: Prepare failed - ' . $conn->error);
  http_response_code(200);
  echo json_encode(['status' => 'received']);
  exit;
}

$stmt->bind_param('s', $requestRef);
$ok = $stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

if (!$ok) {
  error_log('Maya webhook: Update failed for ref=' . $requestRef . ' - ' . $conn->error);
}

if ($affected === 0 && $ok) {
  // No row updated: either already paid (idempotent) or ref not found
  if (function_exists('error_log')) {
    error_log('Maya webhook: No donation updated for ref=' . $requestRef . ' (already paid or not found)');
  }
}

$conn->close();

http_response_code(200);
echo json_encode(['status' => 'received']);
