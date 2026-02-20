
<?php
// donation.php
// Determine selected donation type via ?type=...

$types = [
  'donate' => 'Donate',
  'home' => 'Donate for Home Building',
  'apparel' => 'Purchase an Apparel'
];
$type = isset($_GET['type']) && array_key_exists($_GET['type'], $types)
  ? $_GET['type'] : 'donate';

// Database config - Production
// Auto-detect environment: if localhost, use local config, else use production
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
  die("Connection failed: " . $conn->connect_error);
}

// Handle form submit
$submitted = false;
$receipt = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Validate amount
  $amount = (float)($_POST['amount'] ?? 0);
  if ($amount <= 0) {
    $error = 'Please enter a valid donation amount.';
  } else {
    // Get form data
    $type_key = $_POST['donation_type'] ?? 'donate';
    $type_text = $types[$type_key] ?? 'Donate';
    $frequency = $_POST['frequency'] ?? 'one-time';
    $payment = trim($_POST['payment_method'] ?? 'cash');
    error_log("Selected payment method: " . $payment);
    $name = trim($_POST['donor_name'] ?? '');
    $email = trim($_POST['donor_email'] ?? '');

    // Generate unique SurePay transaction ID
    $merchantTransId = uniqid("don_");

    // Save donation as PENDING first
    $stmt = $conn->prepare("
      INSERT INTO donations 
      (donor_name, email, amount, payment_method, frequency, donation_type, note, merchantTransId, status) 
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $note = '';
    $stmt->bind_param("ssdsssss", $name, $email, $amount, $payment, $frequency, $type_text, $note, $merchantTransId);
    $stmt->execute();
    $stmt->close();

    // Maya Checkout: forward to maya_checkout.php
    if ($payment === 'maya') {
      ?>
      <!DOCTYPE html>
      <html><head><meta charset="utf-8"><title>Redirecting to Maya...</title></head>
      <body style="font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;">
      <form id="mayaForm" method="post" action="maya_checkout.php">
        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
        <input type="hidden" name="email" value="<?php echo htmlspecialchars($email ?: 'donor@example.com'); ?>">
      </form>
      <p>Redirecting to Maya payment...</p>
      <script>document.getElementById('mayaForm').submit();</script>
      </body></html>
      <?php
      exit;
    }

    // If CASH -> show receipt
    if ($payment === 'cash') {
      $submitted = true;
      $receipt = [
        'type' => $type_text,
        'frequency' => $frequency,
        'amount' => number_format($amount, 2),
        'payment' => $payment,
        'name' => $name,
        'email' => $email
      ];
      // Don't return, let the page continue to show receipt
    } else {
      // 🔥 SUREPAY API (create_order)
      $url = "https://payment-master-v1.surepay-prod.com/create_order";

      $payload = [
        "req_name" => "order",
        "merchantCode" => "MATTHEWS2025",
        "merchantName" => "MATTHEWS",
        "order" => [
          "merchantTransId" => $merchantTransId,
          "merchantTransType" => "CASHIER_ORDER",
          "orderMemo" => "Donation",
          "orderTitle" => "Donation to Matthews Home Group Foundation",
          "seller" => [
            "userId" => "",
            "externalUserId" => "SurePay MerchantID",
            "externalUserType" => "SurePay Merchant"
          ],
          "buyer" => [
            "userId" => "",
            "externalUserId" => "Donor",
            "externalUserType" => "Donor"
          ],
          "orderAmount" => [
            "currency" => "PHP",
            "value" => $amount
          ]
        ],
        "notificationUrls" => [
          [
            "type" => "PAY_RETURN",
            "url" => "https://matthewshomefoundation.org/donation_success.php"
          ],
          [
            "type" => "CANCEL_RETURN",
            "url" => "https://matthewshomefoundation.org/donation_cancel.php"
          ]
        ]
      ];

      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_POST, true);
      curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
      curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "surepaykey: sp-matfb0fe3f6924f955d8eb7b4fdfc22d6fba1578"
      ]);
      curl_setopt($ch, CURLOPT_TIMEOUT, 30);
      curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
      
      // SSL Configuration - Auto-detect environment
      $isLocal = ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false || strpos($_SERVER['HTTP_HOST'], '.local') !== false);
      
      if ($isLocal) {
        // Local development - SSL verification may fail, disable temporarily
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
      } else {
        // Production - Always verify SSL certificates for security
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
      }
      
      $response = curl_exec($ch);
      $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $curlError = curl_error($ch);
      curl_close($ch);

      // Log API response for debugging
      if (function_exists('error_log')) {
        error_log("SurePay API Response - HTTP Code: $httpCode");
        error_log("SurePay API Response - Body: " . substr($response, 0, 500));
        if ($curlError) {
          error_log("SurePay API cURL Error: " . $curlError);
        }
      }

      if ($curlError) {
        $error = "API Connection Error: " . $curlError . ". Please check your internet connection or contact support.";
      } else if ($httpCode == 0) {
        $error = "Unable to connect to payment gateway. Please try again later.";
      } else if ($httpCode >= 400) {
        $error = "Payment gateway error (HTTP $httpCode). Please try again or use a different payment method.";
      } else {
        $res = json_decode($response, true);

        if (isset($res["checkoutUrl"])) {
          header("Location: " . $res["checkoutUrl"]);
          exit;
        } else {
          // Better error message handling
          $errorMsg = "Error creating payment order.";
          if (isset($res["message"])) {
            $errorMsg .= " " . $res["message"];
          }
          if (isset($res["error"])) {
            $errorMsg .= " " . $res["error"];
          }
          if (isset($res["code"])) {
            $errorMsg .= " (Code: " . $res["code"] . ")";
          }
          $error = $errorMsg;
          
          // Log full response for debugging
          if (function_exists('error_log')) {
            error_log("SurePay API Error Response: " . json_encode($res));
          }
        }
      }
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="description" content="Make a donation to Matthews Home Group Foundation. Support our mission to provide care and opportunities for children and families in need.">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:url" content="https://matthewshomefoundation.org/donation.php">
<meta property="og:title" content="Donate - Matthews Home Group Foundation">
<meta property="og:description" content="Make a donation to Matthews Home Group Foundation. Support our mission to provide care and opportunities for children and families in need.">
<meta property="og:image" content="https://matthewshomefoundation.org/image/logoo.png">
<meta property="og:site_name" content="Matthews Home Group Foundation">

<!-- Twitter -->
<meta property="twitter:card" content="summary_large_image">
<meta property="twitter:url" content="https://matthewshomefoundation.org/donation.php">
<meta property="twitter:title" content="Donate - Matthews Home Group Foundation">
<meta property="twitter:description" content="Make a donation to Matthews Home Group Foundation. Support our mission to provide care and opportunities for children and families in need.">
<meta property="twitter:image" content="https://matthewshomefoundation.org/image/logoo.png">

<title>Matthews Home Group Foundation — Donation</title>
<link rel="icon" type="image/x-icon" href="image/logoo.ico">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="donation.css">

</head>
<body>

<div class="container">
  <!-- Header -->
  <div class="header">
    <a href="index.html" class="logo">
      <img src="image/logoo.png" alt="Matthews Home Group Foundation" class="logo-img">
      <span>Matthews Home Group Foundation</span>
    </a>
    <a href="index.html" class="back-btn">
      <i class="fas fa-arrow-left"></i>
      Back to Home
    </a>
  </div>
  
  <!-- Hero Section -->
  <div class="hero">
    <div class="hero-content">
      <h1>Make a Difference Today</h1>
      <p>Your generosity helps us provide compassionate care and programs for children and families in need. Every donation, big or small, brings hope and creates lasting change.</p>
      
      <!-- Progress Steps (Visual Guide) -->
      <div class="progress-steps">
        <div class="progress-step active">
          <div class="step-number">1</div>
          <div class="step-label">Select Type</div>
        </div>
        <div class="progress-step <?php echo $submitted ? 'completed' : ''; ?>">
          <div class="step-number"><?php echo $submitted ? '<i class="fas fa-check"></i>' : '2'; ?></div>
          <div class="step-label">Enter Details</div>
        </div>
        <div class="progress-step">
          <div class="step-number">3</div>
          <div class="step-label">Complete Payment</div>
        </div>
      </div>
      
      <!-- Donation Type Tabs -->
      <div class="tabs-container">
        <a class="tab <?php echo $type==='donate'?'active':'';?>" href="?type=donate">
          <i class="fas fa-heart"></i>
          <span>General Donation</span>
        </a>
        <a class="tab <?php echo $type==='home'?'active':'';?>" href="?type=home">
          <i class="fas fa-home"></i>
          <span>Home Building</span>
        </a>
        <a class="tab <?php echo $type==='apparel'?'active':'';?>" href="?type=apparel">
          <i class="fas fa-tshirt"></i>
          <span>Purchase Apparel</span>
        </a>
      </div>
    </div>
  </div>
  
  <!-- Donation Card -->
  <div class="card">
    <div class="card-header">
      <h2 class="card-title"><?php echo htmlspecialchars($types[$type]); ?></h2>
      <p class="card-subtitle">Complete your donation in just a few simple steps</p>
    </div>
    
    <?php if($error): ?>
      <div class="error-message">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
      </div>
    <?php endif; ?>
    
    <?php if($submitted): ?>
      <!-- Receipt Display -->
      <div class="receipt-container">
        <div class="receipt-header">
          <h3 class="receipt-title">
            <i class="fas fa-check-circle"></i>
            Donation Submitted Successfully!
          </h3>
          <span class="receipt-badge">Confirmed</span>
        </div>
        
        <div class="receipt-details">
          <div class="receipt-item">
            <span class="receipt-label">Donation Type</span>
            <span class="receipt-value"><?php echo htmlspecialchars($receipt['type']); ?></span>
          </div>
          <div class="receipt-item">
            <span class="receipt-label">Frequency</span>
            <span class="receipt-value"><?php echo ($receipt['frequency']==='monthly'?'Monthly Recurring':'One-Time'); ?></span>
          </div>
          <div class="receipt-item">
            <span class="receipt-label">Amount</span>
            <span class="receipt-value">₱<?php echo $receipt['amount']; ?></span>
          </div>
          <div class="receipt-item">
            <span class="receipt-label">Payment Method</span>
            <span class="receipt-value"><?php echo strtoupper($receipt['payment']); ?></span>
          </div>
          <?php if($receipt['name']): ?>
          <div class="receipt-item">
            <span class="receipt-label">Donor Name</span>
            <span class="receipt-value"><?php echo htmlspecialchars($receipt['name']); ?></span>
          </div>
          <div class="receipt-item">
            <span class="receipt-label">Email</span>
            <span class="receipt-value"><?php echo htmlspecialchars($receipt['email']); ?></span>
          </div>
          <?php endif; ?>
        </div>
        
        <div class="receipt-actions">
          <a href="#" class="receipt-btn print" onclick="window.print()">
            <i class="fas fa-print"></i>
            Print Receipt
          </a>
          <a href="donation.php" class="receipt-btn share">
            <i class="fas fa-redo"></i>
            Make Another Donation
          </a>
        </div>
      </div>
    <?php else: ?>
      <!-- Donation Form -->
      <form method="post" id="donationForm">
        <input type="hidden" name="donation_type" value="<?php echo $type; ?>">
        
        <!-- Frequency -->
        <div class="form-group">
          <label class="form-label">Select Frequency</label>
          <div class="toggle-group" id="freqToggle">
            <button type="button" class="toggle-option active" data-val="one-time">
              <i class="fas fa-calendar-day"></i>
              One-Time
            </button>
            <button type="button" class="toggle-option" data-val="monthly">
              <i class="fas fa-calendar-alt"></i>
              Monthly
            </button>
          </div>
          <input type="hidden" name="frequency" id="frequency" value="one-time">
          <p class="form-note">Monthly donations provide sustained support for our ongoing programs.</p>
        </div>
        
        <!-- Amount -->
        <div class="form-group">
          <label class="form-label">Select Amount (PHP)</label>
          <div class="amount-grid" id="amountButtons">
            <button type="button" class="amount-option" data-amt="200">
              ₱200
              <span class="note">Provides meals for 5 children</span>
            </button>
            <button type="button" class="amount-option" data-amt="500">
              ₱500
              <span class="note">School supplies for 2 children</span>
            </button>
            <button type="button" class="amount-option" data-amt="1000">
              ₱1,000
              <span class="note">Medical care for a child</span>
            </button>
            <button type="button" class="amount-option" data-amt="2000">
              ₱2,000
              <span class="note">Supports a family for a week</span>
            </button>
          </div>
          
          <div class="amount-custom">
            <div class="prefix">₱</div>
            <input type="number" min="1" step="1" placeholder="Enter custom amount" id="amountOther" name="amount_other">
          </div>
          <input type="hidden" name="amount" id="amount" value="">
          <p class="form-note">All donations are tax-deductible. You'll receive a receipt via email.</p>
        </div>
        
        <!-- Donor Info -->
        <div class="form-group">
          <label class="form-label">Donor Information (Optional)</label>
          <div class="donor-grid">
            <div class="input-group">
              <i class="fas fa-user input-icon"></i>
              <input name="donor_name" placeholder="Full Name" />
            </div>
            <div class="input-group">
              <i class="fas fa-envelope input-icon"></i>
              <input name="donor_email" placeholder="Email Address" type="email" />
            </div>
          </div>
          <p class="form-note">Providing your information helps us send a receipt and updates about our work.</p>
        </div>
        
        <!-- Payment Method -->
        <div class="form-group">
          <label class="form-label">Select Payment Method</label>
          <div class="payment-methods">
            <div class="payment-option">
              <input type="radio" name="payment_method" value="cash" id="cash" checked>
              <label for="cash">
                <div class="payment-icon">
                  <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="payment-name">Cash</div>
                <div class="payment-desc">In-person donation</div>
              </label>
            </div>
            
            <div class="payment-option">
              <input type="radio" name="payment_method" value="maya" id="maya">
              <label for="maya">
                <div class="payment-icon">
                  <i class="fas fa-mobile-alt"></i>
                </div>
                <div class="payment-name">Maya</div>
                <div class="payment-desc">Pay via Maya app</div>
              </label>
            </div>
            
            <div class="payment-option">
              <input type="radio" name="payment_method" value="gcash" id="gcash">
              <label for="gcash">
                <div class="payment-icon">
                  <i class="fas fa-wallet"></i>
                </div>
                <div class="payment-name">GCash</div>
                <div class="payment-desc">Via SurePay</div>
              </label>
            </div>
          </div>
        </div>
        
        <!-- Submit Button -->
        <div class="actions">
          <button class="submit-btn" type="submit" id="submitBtn">
            <i class="fas fa-lock"></i>
            <span>PROCEED TO PAYMENT</span>
          </button>
          <p class="form-note" style="margin-top: 15px;">
            <i class="fas fa-shield-alt"></i> Your payment information is secure and encrypted.
          </p>
        </div>
      </form>
    <?php endif; ?>
  </div>
  
  <!-- Footer -->
  <div class="footer">
    <p>© <?php echo date('Y'); ?> Matthews Home Group Foundation. All donations are tax-deductible.</p>
    <p>For assistance, contact us at <a href="mailto:info@matthewshomefoundation.org">info@matthewshomefoundation.org</a></p>
  </div>
</div>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
  <div class="loading-spinner"></div>
  <p>Processing your donation...</p>
</div>

<script>
// Frequency toggle
const freqToggle = document.getElementById('freqToggle');
const freqHidden = document.getElementById('frequency');
freqToggle.querySelectorAll('.toggle-option').forEach(btn => {
  btn.addEventListener('click', () => {
    freqToggle.querySelectorAll('.toggle-option').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    freqHidden.value = btn.dataset.val;
    
    // Update UI based on frequency
    updateAmountOptions();
  });
});

// Amount selection
const amountBtns = document.querySelectorAll('.amount-option');
const amountHidden = document.getElementById('amount');
const amountOther = document.getElementById('amountOther');

function selectAmount(val) {
  amountBtns.forEach(b => b.classList.remove('active'));
  if (val) amountHidden.value = val;
}

amountBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    selectAmount(btn.dataset.amt);
    btn.classList.add('active');
    amountOther.value = '';
  });
});

amountOther.addEventListener('input', () => {
  amountBtns.forEach(b => b.classList.remove('active'));
  amountHidden.value = amountOther.value;
});

// Update amount options based on frequency
function updateAmountOptions() {
  const isMonthly = freqHidden.value === 'monthly';
  const amountOptions = document.querySelectorAll('.amount-option');
  
  if (isMonthly) {
    // For monthly donations, show smaller amounts with monthly impact
    amountOptions[0].innerHTML = '₱100<span class="note">Monthly meals for a child</span>';
    amountOptions[0].dataset.amt = '100';
    
    amountOptions[1].innerHTML = '₱250<span class="note">Monthly school supplies</span>';
    amountOptions[1].dataset.amt = '250';
    
    amountOptions[2].innerHTML = '₱500<span class="note">Monthly medical fund</span>';
    amountOptions[2].dataset.amt = '500';
    
    amountOptions[3].innerHTML = '₱1,000<span class="note">Supports a family monthly</span>';
    amountOptions[3].dataset.amt = '1000';
  } else {
    // For one-time donations, show larger amounts
    amountOptions[0].innerHTML = '₱200<span class="note">Provides meals for 5 children</span>';
    amountOptions[0].dataset.amt = '200';
    
    amountOptions[1].innerHTML = '₱500<span class="note">School supplies for 2 children</span>';
    amountOptions[1].dataset.amt = '500';
    
    amountOptions[2].innerHTML = '₱1,000<span class="note">Medical care for a child</span>';
    amountOptions[2].dataset.amt = '1000';
    
    amountOptions[3].innerHTML = '₱2,000<span class="note">Supports a family for a week</span>';
    amountOptions[3].dataset.amt = '2000';
  }
}

// Form validation and submission
const donationForm = document.getElementById('donationForm');
const submitBtn = document.getElementById('submitBtn');
const loadingOverlay = document.getElementById('loadingOverlay');

donationForm.addEventListener('submit', function(e) {
  // Validate amount
  if (!amountHidden.value || parseFloat(amountHidden.value) <= 0) {
    e.preventDefault();
    alert('Please enter a valid donation amount.');
    return;
  }
  
  // Validate payment method for GCash
  const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
  if (paymentMethod === 'gcash' && parseFloat(amountHidden.value) < 1) {
    e.preventDefault();
    alert('Minimum donation amount for GCash is ₱1.');
    return;
  }
  
  // Show loading overlay
  loadingOverlay.classList.add('active');
  
  // For demo purposes, hide loading after 2 seconds if not redirected
  setTimeout(() => {
    loadingOverlay.classList.remove('active');
  }, 2000);
});

// Set default amount
window.addEventListener('DOMContentLoaded', () => {
  // Select 500 pesos by default
  const defaultBtn = document.querySelector('.amount-option[data-amt="500"]');
  if (defaultBtn) {
    defaultBtn.click();
  }
  
  // Add animation to form elements
  const formGroups = document.querySelectorAll('.form-group');
  formGroups.forEach((group, index) => {
    group.style.opacity = '0';
    group.style.transform = 'translateY(20px)';
    group.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    
    setTimeout(() => {
      group.style.opacity = '1';
      group.style.transform = 'translateY(0)';
    }, 100 * index);
  });
});

// Print receipt functionality
if (document.querySelector('.receipt-container')) {
  // Add print styles
  const printStyle = document.createElement('style');
  printStyle.innerHTML = `
    @media print {
      .header, .hero, .footer, .back-btn, .receipt-actions {
        display: none !important;
      }
      .card {
        box-shadow: none !important;
        padding: 0 !important;
      }
      .receipt-container {
        border: 2px solid #000 !important;
      }
    }
  `;
  document.head.appendChild(printStyle);
}
</script>

</body>
</html>