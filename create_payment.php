<?php
/**
 * SurePay GCash Webpay H5 Redirect – Create Order (NON-QR)
 * Merchant: MATTHEWS2025
 * API: https://payment-master-v1.surepay-prod.com/create_order
 *
 * This flow requests GCash Webpay H5 Redirect only. We do NOT use Cashier QR.
 * Payload includes H5/Webpay product hints (payMethod, channelType, etc.) so
 * the gateway returns an H5 checkout URL when supported.
 *
 * ---------------------------------------------------------------------------
 * Webpay H5 vs QR Cashier
 * ---------------------------------------------------------------------------
 * - H5 Redirect: user is sent to a GCash Webpay page (or app) to complete payment.
 * - QR Cashier: user sees a QR code to scan (gcash-cashier-web).
 * This script explicitly requests H5. If checkoutUrl still contains
 * "gcash-cashier-web", we log a warning—merchant may need to be configured
 * for Webpay H5 in SurePay.
 * ---------------------------------------------------------------------------
 */

// ---------------------------------------------------------------------------
// Configuration
// ---------------------------------------------------------------------------
define('SUREPAY_KEY', 'sp-matfb0fe3f6924f955d8eb7b4fdfc22d6fba1578');
define('MERCHANT_CODE', 'MATTHEWS2025');
define('SUREPAY_CREATE_ORDER_URL', 'https://payment-master-v1.surepay-prod.com/create_order');

// H5 Webpay product hints (SurePay may use these to return H5 URL instead of QR)
define('SUREPAY_PAY_METHOD_H5', 'WEBPAY_H5');
define('SUREPAY_CHANNEL_TYPE_H5', 'H5');
define('SUREPAY_PAYMENT_PRODUCT_WEBPAY', 'WEBPAY');

$isLocal = (
    ($_SERVER['HTTP_HOST'] ?? '') === 'localhost'
    || strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false
    || strpos($_SERVER['HTTP_HOST'] ?? '', '.local') !== false
);
define('BASE_URL', $isLocal
    ? 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['SCRIPT_NAME'] ?? '')
    : 'https://matthewshomefoundation.org'
);

// ---------------------------------------------------------------------------
// Logging – request/response and warnings to logs/surepay_create_order.log
// ---------------------------------------------------------------------------
function surepayLog(string $message, string $context = ''): void {
    $dir = __DIR__ . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $line = date('Y-m-d H:i:s') . ' ' . $message;
    if ($context !== '') {
        $line .= ' ' . $context;
    }
    $line .= PHP_EOL;
    @file_put_contents($dir . '/surepay_create_order.log', $line, FILE_APPEND | LOCK_EX);
}

// ---------------------------------------------------------------------------
// Mobile detection (User-Agent) – for logging; redirect is same for both
// ---------------------------------------------------------------------------
function isMobileDevice(): bool {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $mobileKeywords = ['Mobile', 'Android', 'iPhone', 'iPad', 'iPod', 'webOS', 'BlackBerry', 'IEMobile', 'Opera Mini'];
    foreach ($mobileKeywords as $keyword) {
        if (stripos($ua, $keyword) !== false) {
            return true;
        }
    }
    return false;
}

// ---------------------------------------------------------------------------
// Validate checkoutUrl: log warning if QR Cashier, proceed if H5 or unknown
// ---------------------------------------------------------------------------
function validateCheckoutUrl(string $checkoutUrl): void {
    if (stripos($checkoutUrl, 'gcash-cashier-web') !== false) {
        surepayLog('WARNING: Merchant still configured for QR mode. checkoutUrl contains gcash-cashier-web. Request Webpay H5 in SurePay.', $checkoutUrl);
        return;
    }
    // H5/Webpay-style URL; proceed normally
    if (preg_match('/webpay|h5|redirect/i', $checkoutUrl)) {
        surepayLog('CHECKOUT_URL_OK: Webpay H5 endpoint detected.', $checkoutUrl);
    } else {
        surepayLog('CHECKOUT_URL: Proceeding with redirect.', $checkoutUrl);
    }
}

// ---------------------------------------------------------------------------
// DB config (same pattern as rest of project)
// ---------------------------------------------------------------------------
function getDbConfig(): array {
    $local = (
        ($_SERVER['HTTP_HOST'] ?? '') === 'localhost'
        || strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false
        || strpos($_SERVER['HTTP_HOST'] ?? '', '.local') !== false
    );
    if ($local) {
        return [
            'host' => '127.0.0.1',
            'port' => '4306',
            'user' => 'root',
            'pass' => '',
            'name' => 'donations_db',
        ];
    }
    return [
        'host' => '127.0.0.1',
        'port' => '3306',
        'user' => 'u865638873_donation',
        'pass' => '4NFQYL;sQ',
        'name' => 'u865638873_donation',
    ];
}

// ---------------------------------------------------------------------------
// Save pending payment (PDO prepared statement) for webhook lookup
// ---------------------------------------------------------------------------
function savePendingPayment(PDO $pdo, string $merchantTransId, float $amount): bool {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO payments (merchant_trans_id, amount, status) VALUES (?, ?, ?)'
        );
        $stmt->execute([$merchantTransId, $amount, 'pending']);
        return true;
    } catch (PDOException $e) {
        surepayLog('PDO_ERROR ' . $e->getMessage());
        error_log('SurePay create_payment PDO: ' . $e->getMessage());
        return false;
    }
}

// ---------------------------------------------------------------------------
// Create order via SurePay create_order API – Webpay H5 Redirect flow only.
// Builds H5-specific payload, sends POST with surepaykey, logs request/response,
// returns checkoutUrl or error info. No QR logic.
// ---------------------------------------------------------------------------
function createOrderWebpayH5(
    string $merchantTransId,
    float $amount,
    string $orderTitle,
    string $orderMemo,
    bool $verifySsl
): array {
    $baseUrl = rtrim(BASE_URL, '/');
    $payload = [
        'req_name'          => 'order',
        'merchantCode'       => MERCHANT_CODE,
        'merchantName'       => 'MATTHEWS',
        // H5 Webpay product selection (avoid Cashier QR when supported by SurePay)
        'payMethod'         => SUREPAY_PAY_METHOD_H5,
        'channelType'       => SUREPAY_CHANNEL_TYPE_H5,
        'paymentProductType' => SUREPAY_PAYMENT_PRODUCT_WEBPAY,
        'order'             => [
            'merchantTransId'   => $merchantTransId,
            'merchantTransType' => 'CASHIER_ORDER',
            'orderMemo'         => $orderMemo,
            'orderTitle'        => $orderTitle,
            'seller' => [
                'userId'          => '',
                'externalUserId'   => 'SurePay MerchantID',
                'externalUserType' => 'SurePay Merchant',
            ],
            'buyer' => [
                'userId'          => '',
                'externalUserId'   => 'Customer',
                'externalUserType' => 'Customer',
            ],
            'orderAmount' => [
                'currency' => 'PHP',
                'value'     => round($amount, 2),
            ],
        ],
        'notificationUrls' => [
            ['type' => 'PAY_RETURN',    'url' => $baseUrl . '/payment_success.php'],
            ['type' => 'CANCEL_RETURN', 'url' => $baseUrl . '/payment_failed.php'],
        ],
    ];

    $jsonPayload = json_encode($payload);
    surepayLog('REQUEST (Webpay H5)', $jsonPayload);

    $ch = curl_init(SUREPAY_CREATE_ORDER_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST          => true,
        CURLOPT_POSTFIELDS    => $jsonPayload,
        CURLOPT_HTTPHEADER    => [
            'Content-Type: application/json',
            'surepaykey: ' . SUREPAY_KEY,
        ],
        CURLOPT_TIMEOUT         => 30,
        CURLOPT_CONNECTTIMEOUT  => 10,
    ]);
    if (!$verifySsl) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    } else {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    }

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    surepayLog("RESPONSE HTTP {$httpCode}", $response);

    if ($curlError !== '') {
        surepayLog('CURL_ERROR ' . $curlError);
        return ['error' => 'connection', 'message' => $curlError];
    }

    if ($httpCode >= 400) {
        return ['error' => 'gateway', 'message' => "HTTP {$httpCode}", 'response' => $response];
    }

    $res = json_decode($response, true);
    $checkoutUrl = isset($res['checkoutUrl']) && is_string($res['checkoutUrl']) ? $res['checkoutUrl'] : null;

    if ($checkoutUrl === null || $checkoutUrl === '') {
        surepayLog('MISSING_CHECKOUT_URL', $response);
        return [
            'error'   => 'no_checkout_url',
            'message' => $res['message'] ?? $res['error'] ?? 'No checkoutUrl',
            'response' => $response,
        ];
    }

    return ['checkoutUrl' => $checkoutUrl];
}

// ===========================================================================
// Request handling
// ===========================================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$amount      = isset($_POST['amount']) ? (float) $_POST['amount'] : 0;
$orderTitle  = trim($_POST['order_title'] ?? 'Payment to Matthews Home Foundation');
$orderMemo   = trim($_POST['order_memo'] ?? 'Payment');

if ($amount <= 0) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Invalid amount']);
    exit;
}

$merchantTransId = 'pay_' . uniqid('', true);

// ---------------------------------------------------------------------------
// PDO – save pending payment so webhook can update by merchant_trans_id
// ---------------------------------------------------------------------------
$db = getDbConfig();
$dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    savePendingPayment($pdo, $merchantTransId, $amount);
} catch (PDOException $e) {
    surepayLog('PDO_CONNECT_ERROR ' . $e->getMessage());
    error_log('SurePay create_payment PDO connect: ' . $e->getMessage());
}

// ---------------------------------------------------------------------------
// Create order (Webpay H5); SSL verification off only in local
// ---------------------------------------------------------------------------
$result = createOrderWebpayH5(
    $merchantTransId,
    $amount,
    $orderTitle,
    $orderMemo,
    !$isLocal
);

if (isset($result['error'])) {
    $code = 502;
    $msg  = 'Payment gateway error. Please try again.';
    if ($result['error'] === 'connection') {
        $msg = 'Payment gateway connection failed. Please try again.';
    } elseif ($result['error'] === 'no_checkout_url') {
        $msg = $result['message'] ?? $msg;
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $msg]);
    exit;
}

$checkoutUrl = $result['checkoutUrl'];

// ---------------------------------------------------------------------------
// Validate checkout URL: warn if still QR Cashier, else proceed
// ---------------------------------------------------------------------------
validateCheckoutUrl($checkoutUrl);

// ---------------------------------------------------------------------------
// Device handling: mobile → redirect directly; desktop → redirect (H5 may fallback)
// Same action for both: immediate redirect to checkoutUrl.
// ---------------------------------------------------------------------------
if (isMobileDevice()) {
    surepayLog('REDIRECT mobile', $checkoutUrl);
} else {
    surepayLog('REDIRECT desktop', $checkoutUrl);
}

header('Location: ' . $checkoutUrl);
exit;
