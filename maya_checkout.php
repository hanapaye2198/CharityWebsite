<?php
/**
 * Maya Checkout - Creates Maya Checkout session and redirects to payment page.
 * Receives POST: amount, email
 * Sandbox: https://pg-sandbox.paymaya.com/checkout/v1/checkouts
 */

// ============ CONFIGURATION ============
// Replace with your Maya Public Key (format: pk-xxxxxxxxxxxxxxxx)
define('MAYA_PUBLIC_KEY', 'pk-tl6NVVDxayrcHAZhzsJ9uxpmEuTObYSFHuwVsc1VlFS');

$ch = null;

try {
    // Only accept POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Use POST.');
    }

    // Get and validate inputs
    $amount = (float)($_POST['amount'] ?? 0);
    $email = trim($_POST['email'] ?? '');

    if ($amount <= 0) {
        throw new Exception('Invalid amount. Must be greater than 0.');
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = 'donor@example.com'; // Fallback for optional email
    }

    // Build base URL for redirect callbacks
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $baseUrl = rtrim($protocol . '://' . $host . dirname($_SERVER['SCRIPT_NAME']), '/');

    // Unique reference for this donation
    $requestRef = 'don_' . uniqid() . '_' . time();

    // Maya Checkout payload
    $payload = [
        'totalAmount' => [
            'value' => round($amount, 2),
            'currency' => 'PHP'
        ],
        'buyer' => [
            'firstName' => 'Donor',
            'lastName' => 'User',
            'contact' => [
                'email' => $email
            ]
        ],
        'redirectUrl' => [
            'success' => $baseUrl . '/success.php',
            'failure' => $baseUrl . '/failed.php',
            'cancel' => $baseUrl . '/cancel.php'
        ],
        'requestReferenceNumber' => $requestRef
    ];

    // Basic Auth: public key as username, empty password
    $authString = MAYA_PUBLIC_KEY . ':';
    $authBase64 = base64_encode($authString);

    $url = 'https://pg.paymaya.com/checkout/v1/checkouts';


    $ch = curl_init($url);
    if ($ch === false) {
        throw new Exception('Failed to initialize cURL.');
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Basic ' . $authBase64
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    // Local dev: disable SSL verify if needed
    $isLocal = ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false);
    if ($isLocal) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    }

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    $ch = null;

    if ($curlError) {
        throw new Exception('API Connection Error: ' . $curlError);
    }

    $data = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300 && isset($data['redirectUrl'])) {
        header('Location: ' . $data['redirectUrl']);
        exit;
    }

    // Error: output full response for debugging
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error' => true,
        'httpCode' => $httpCode,
        'response' => $data ?: $response,
        'raw' => $response
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    if ($ch !== null && is_resource($ch)) {
        curl_close($ch);
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
