<?php
/**
 * Maya Donation Success Page
 * Verifies payment status via Maya API before showing Confirmed.
 * GET param: checkoutId (Maya appends this when redirecting)
 */

define('MAYA_PUBLIC_KEY', 'pk-tl6NVVDxayrcHAZhzsJ9uxpmEuTObYSFHuwVsc1VlFS');

// Statuses that mean payment is completed (Confirmed)
define('MAYA_STATUS_COMPLETED', ['PAYMENT_SUCCESS', 'DONE', 'CAPTURED']);

$checkoutId = trim($_GET['checkoutId'] ?? $_GET['id'] ?? '');
$status = null;
$apiResponse = null;
$error = null;
$confirmed = false;

if ($checkoutId !== '') {
    // Call Maya API to verify payment status
    // checkoutId = paymentId; use GET /payments/v1/payments/{paymentId}/status (Public key)
    $url = 'https://pg-sandbox.paymaya.com/payments/v1/payments/' . urlencode($checkoutId) . '/status';

    $authString = MAYA_PUBLIC_KEY . ':';
    $authBase64 = base64_encode($authString);

    $ch = curl_init($url);
    if ($ch !== false) {
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Basic ' . $authBase64
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);

        $isLocal = ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false);
        if ($isLocal) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            $error = 'API connection failed: ' . $curlError;
            $apiResponse = $response;
        } else {
            $data = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $error = 'Invalid API response (JSON decode failed)';
                $apiResponse = $response;
            } elseif ($httpCode >= 200 && $httpCode < 300 && is_array($data)) {
                $status = $data['status'] ?? null;
                $apiResponse = $data;
                if ($status !== null && in_array($status, MAYA_STATUS_COMPLETED, true)) {
                    $confirmed = true;
                }
            } else {
                $error = 'API error (HTTP ' . $httpCode . ')';
                $apiResponse = $data ?: $response;
            }
        }
    } else {
        $error = 'Failed to initialize cURL';
    }
} else {
    $error = 'No checkout ID provided. Unable to verify payment.';
}

// Optional: set debug=1 in URL to print full API response
$debug = isset($_GET['debug']) && $_GET['debug'] === '1';

if ($debug && $apiResponse !== null) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'checkoutId' => $checkoutId,
        'status' => $status,
        'confirmed' => $confirmed,
        'error' => $error,
        'apiResponse' => $apiResponse
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo $confirmed ? 'Payment Successful' : ($error ? 'Payment Verification' : 'Payment Status'); ?> - Matthews Home Group Foundation</title>
<link rel="icon" type="image/x-icon" href="image/logoo.ico">
<link rel="stylesheet" href="style.css">
<style>
body { font-family: sans-serif; background: #f0f7fa; min-height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; padding: 20px; }
.card { background: #fff; padding: 40px; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); text-align: center; max-width: 420px; }
.icon { font-size: 4rem; margin-bottom: 20px; }
.icon.confirmed { color: #10b981; }
.icon.pending { color: #f59e0b; }
.icon.failed { color: #ef4444; }
h1 { color: #1a1a1a; margin-bottom: 10px; font-size: 1.5rem; }
p { color: #6b7280; margin-bottom: 20px; line-height: 1.6; }
.status-badge { display: inline-block; padding: 6px 14px; border-radius: 50px; font-weight: 700; font-size: 0.9rem; margin-bottom: 15px; }
.status-badge.confirmed { background: #d1fae5; color: #059669; }
.status-badge.pending { background: #fef3c7; color: #b45309; }
.status-badge.failed { background: #fee2e2; color: #b91c1c; }
a { display: inline-block; padding: 12px 24px; background: #2bb9bf; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; margin: 5px; }
a:hover { background: #20a7ad; }
a.secondary { background: #e5e7eb; color: #374151; }
a.secondary:hover { background: #d1d5db; }
</style>
</head>
<body>
<div class="card">
  <?php if ($confirmed): ?>
    <div class="icon confirmed">✓</div>
    <div class="status-badge confirmed">Confirmed</div>
    <h1>Payment Successful</h1>
    <p>Your donation has been completed and verified. Thank you for your support!</p>
  <?php elseif ($error): ?>
    <div class="icon failed">✕</div>
    <div class="status-badge failed">Verification Failed</div>
    <h1>Unable to Verify Payment</h1>
    <p><?php echo htmlspecialchars($error); ?></p>
    <p>If you completed payment, please contact us with your transaction details.</p>
  <?php else: ?>
    <div class="icon pending">⏳</div>
    <div class="status-badge pending"><?php echo $status ? htmlspecialchars($status) : 'Pending'; ?></div>
    <h1>Payment Not Yet Completed</h1>
    <p>Your payment status: <strong><?php echo $status ? htmlspecialchars($status) : 'Unknown'; ?></strong></p>
    <p>Payment has not been confirmed. Please complete payment or try again.</p>
  <?php endif; ?>
  <div>
    <a href="donation.php"><?php echo $confirmed ? 'Donate Again' : 'Try Again'; ?></a>
    <a href="index.html" class="secondary">Return Home</a>
  </div>
</div>
</body>
</html>
