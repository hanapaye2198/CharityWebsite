<?php
/**
 * SurePay GCash – Payment Success Return (PAY_RETURN)
 * User is redirected here after completing payment successfully.
 * Final status is updated by surepay_webhook.php; this page is for display only.
 */

$pageTitle = 'Payment Successful';
$message = 'Thank you. Your payment was successful.';
$merchantTransId = isset($_GET['merchantTransId']) ? trim($_GET['merchantTransId']) : '';

// Optional: look up payment from DB to show amount or confirm status
$amount = null;
$status = null;
$isLocal = (
    ($_SERVER['HTTP_HOST'] ?? '') === 'localhost'
    || strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false
    || strpos($_SERVER['HTTP_HOST'] ?? '', '.local') !== false
);
if ($isLocal) {
    $dbHost = '127.0.0.1';
    $dbPort = '4306';
    $dbUser = 'root';
    $dbPass = '';
    $dbName = 'donations_db';
} else {
    $dbHost = '127.0.0.1';
    $dbPort = '3306';
    $dbUser = 'u865638873_donation';
    $dbPass = '4NFQYL;sQ';
    $dbName = 'u865638873_donation';
}

if ($merchantTransId !== '') {
    try {
        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $stmt = $pdo->prepare(
            'SELECT amount, status FROM payments WHERE merchant_trans_id = ? LIMIT 1'
        );
        $stmt->execute([$merchantTransId]);
        $row = $stmt->fetch();
        if ($row) {
            $amount = $row['amount'];
            $status = $row['status'];
        }
    } catch (PDOException $e) {
        // Non-critical; page still shows success
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <style>
    body { font-family: system-ui, sans-serif; max-width: 480px; margin: 2rem auto; padding: 1rem; text-align: center; }
    h1 { color: #0a0; }
    .amount { font-size: 1.25rem; font-weight: bold; margin: 0.5rem 0; }
    a { color: #06c; }
  </style>
</head>
<body>
  <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
  <p><?php echo htmlspecialchars($message); ?></p>
  <?php if ($amount !== null): ?>
    <p class="amount">Amount: PHP <?php echo number_format((float) $amount, 2); ?></p>
  <?php endif; ?>
  <p><a href="index.html">Return to home</a> &nbsp;|&nbsp; <a href="way-to-give.html">Donate again</a></p>
</body>
</html>
