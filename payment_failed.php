<?php
/**
 * SurePay GCash – Payment Cancelled / Failed Return (CANCEL_RETURN)
 * User is redirected here when they cancel or when payment fails.
 * Webhook may still update status to 'failed'; this page is for display only.
 */

$pageTitle = 'Payment Cancelled or Failed';
$message = 'Your payment was cancelled or could not be completed. No amount was charged.';
$merchantTransId = isset($_GET['merchantTransId']) ? trim($_GET['merchantTransId']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <style>
    body { font-family: system-ui, sans-serif; max-width: 480px; margin: 2rem auto; padding: 1rem; text-align: center; }
    h1 { color: #c00; }
    a { color: #06c; }
  </style>
</head>
<body>
  <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
  <p><?php echo htmlspecialchars($message); ?></p>
  <p><a href="index.html">Return to home</a> &nbsp;|&nbsp; <a href="way-to-give.html">Try again</a></p>
</body>
</html>
