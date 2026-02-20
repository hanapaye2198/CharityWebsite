<?php
/**
 * SurePay GCash QR Webhook Handler
 * Merchant: MATTHEWS2025
 *
 * Accepts POST JSON callbacks from SurePay for successful or failed transactions.
 * Production-ready, native PHP, no framework.
 *
 * SECURITY NOTES (production):
 * - Disable display_errors (php.ini: display_errors = Off)
 * - Use HTTPS only; enforce SSL at web server or load balancer
 * - Consider IP whitelisting for SurePay callback source IPs
 * - Store SUREPAY_KEY and DB credentials outside web root or in .env (not in version control)
 * - Ensure logs/ is not web-accessible
 */

// ---------------------------------------------------------------------------
// Configuration constants (use .env or config file in production)
// Example .env-style:
//   SUREPAY_KEY=sp-your-webhook-secret-key
//   DB_HOST=127.0.0.1
//   DB_NAME=donations_db
//   DB_USER=root
//   DB_PASS=your_password
// ---------------------------------------------------------------------------
defined('SUREPAY_KEY')   || define('SUREPAY_KEY', getenv('SUREPAY_KEY') ?: 'sp-matfb0fe3f6924f955d8eb7b4fdfc22d6fba1578');
defined('DB_HOST')       || define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
defined('DB_NAME')       || define('DB_NAME', getenv('DB_NAME') ?: 'donations_db');
defined('DB_USER')       || define('DB_USER', getenv('DB_USER') ?: 'root');
defined('DB_PASS')       || define('DB_PASS', getenv('DB_PASS') ?: '');

// ---------------------------------------------------------------------------
// Helper: Send JSON response and exit
// ---------------------------------------------------------------------------
function sendJson(int $code, array $body): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}

// ---------------------------------------------------------------------------
// 1. Accept POST only
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// ---------------------------------------------------------------------------
// 2. Read raw JSON body
// ---------------------------------------------------------------------------
$rawPayload = file_get_contents('php://input');

// ---------------------------------------------------------------------------
// 3. Decode JSON safely
// ---------------------------------------------------------------------------
$data = json_decode($rawPayload, true);
if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// ---------------------------------------------------------------------------
// 4. Validate required fields
// ---------------------------------------------------------------------------
$merchantTransId = $data['merchantTransId'] ?? null;
$acquirementStatus = $data['acquirementStatus'] ?? null;

if (empty($merchantTransId) || !is_string($merchantTransId)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing or invalid merchantTransId']);
    exit;
}
if (!isset($acquirementStatus) || $acquirementStatus === '') {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing acquirementStatus']);
    exit;
}

// ---------------------------------------------------------------------------
// 5. Validate surepaykey header
// ---------------------------------------------------------------------------
$surepayKeyHeader = null;
if (function_exists('getallheaders')) {
    $headers = getallheaders();
    foreach ($headers as $name => $value) {
        if (strtolower($name) === 'surepaykey') {
            $surepayKeyHeader = $value;
            break;
        }
    }
}
if ($surepayKeyHeader === null && isset($_SERVER['HTTP_SUREPAYKEY'])) {
    $surepayKeyHeader = $_SERVER['HTTP_SUREPAYKEY'];
}

if ($surepayKeyHeader === null || !hash_equals(SUREPAY_KEY, (string) $surepayKeyHeader)) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// ---------------------------------------------------------------------------
// 6. PDO MySQL connection
// ---------------------------------------------------------------------------
$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    error_log('SurePay webhook PDO error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// ---------------------------------------------------------------------------
// 7. Find record by merchant_trans_id
// ---------------------------------------------------------------------------
try {
    $stmt = $pdo->prepare('SELECT id, status FROM payments WHERE merchant_trans_id = ? LIMIT 1');
    $stmt->execute([$merchantTransId]);
    $row = $stmt->fetch();
} catch (PDOException $e) {
    error_log('SurePay webhook SELECT error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database error']);
    exit;
}

if ($row === false) {
    $result = 'Payment not found';
    header('Content-Type: application/json');
    echo json_encode(['message' => 'Webhook received']);
    goto log_and_respond;
}

$paymentId = (int) $row['id'];
$currentStatus = $row['status'];

// ---------------------------------------------------------------------------
// 8. Idempotent: if already paid, do not update
// ---------------------------------------------------------------------------
if ($currentStatus === 'paid') {
    $result = 'Already processed';
    header('Content-Type: application/json');
    echo json_encode(['message' => 'Already processed']);
    goto log_and_respond;
}

// ---------------------------------------------------------------------------
// 9. Update based on acquirementStatus
// ---------------------------------------------------------------------------
$isSuccess = (strtoupper((string) $acquirementStatus) === 'SUCCESS');

if ($isSuccess) {
    $acquirementId = $data['acquirementId'] ?? null;
    $transactionId = $data['transactionId'] ?? null;
    try {
        $updateStmt = $pdo->prepare(
            'UPDATE payments SET status = ?, acquirement_id = ?, transaction_id = ?, raw_payload = ?, updated_at = NOW() WHERE id = ?'
        );
        $updateStmt->execute([
            'paid',
            $acquirementId,
            $transactionId,
            $rawPayload,
            $paymentId,
        ]);
        $result = 'Updated to paid';
    } catch (PDOException $e) {
        error_log('SurePay webhook UPDATE error: ' . $e->getMessage());
        $result = 'Update failed: ' . $e->getMessage();
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database update failed']);
        goto log_and_respond;
    }
} else {
    try {
        $updateStmt = $pdo->prepare(
            'UPDATE payments SET status = ?, raw_payload = ?, updated_at = NOW() WHERE id = ?'
        );
        $updateStmt->execute(['failed', $rawPayload, $paymentId]);
        $result = 'Updated to failed';
    } catch (PDOException $e) {
        error_log('SurePay webhook UPDATE error: ' . $e->getMessage());
        $result = 'Update failed: ' . $e->getMessage();
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database update failed']);
        goto log_and_respond;
    }
}

// ---------------------------------------------------------------------------
// 11. Success response (fall-through from successful update)
// ---------------------------------------------------------------------------
header('Content-Type: application/json');
echo json_encode(['message' => 'Webhook received']);

// ---------------------------------------------------------------------------
// 10. Log raw payload, headers, and processing result
// ---------------------------------------------------------------------------
log_and_respond:
$logDir = __DIR__ . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
$logFile = $logDir . '/surepay_webhook.log';
$headersForLog = function_exists('getallheaders') ? json_encode(getallheaders()) : 'N/A';
$logLine = sprintf(
    "[%s] raw_payload=%s | headers=%s | result=%s\n",
    date('Y-m-d H:i:s'),
    $rawPayload,
    $headersForLog,
    $result ?? 'Webhook received'
);
@file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
