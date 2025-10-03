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

// Handle form submit (demo only)
$submitted = false;
$receipt = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submitted = true;
  $receipt = [
    'type' => $types[$_POST['donation_type']] ?? 'Donate',
    'frequency' => $_POST['frequency'] ?? 'one-time',
    'amount' => number_format((float)($_POST['amount'] ?? 0), 2),
    'payment' => $_POST['payment_method'] ?? 'cash',
    'name' => trim($_POST['donor_name'] ?? ''),
    'email' => trim($_POST['donor_email'] ?? '')
  ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Matthews Home Group Foundation — Donation</title>
<style>
:root{
  --cyan:#2bb9bf;      /* accent teal */
  --cyan-600:#20a7ad;
  --yellow:#ffd85a;    /* button */
  --bg:#faf7f0;        /* soft bg */
  --text:#2b2f33;
  --muted:#6b7280;
  --card:#ffffff;
  --shadow:0 10px 25px rgba(0,0,0,.08);
  --ring:0 0 0 3px rgba(43,185,191,.15);
}
*{box-sizing:border-box}
html,body{margin:0;padding:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,Inter,Arial,sans-serif;color:var(--text);background:var(--bg)}
.container{max-width:1000px;margin:0 auto;padding:40px 20px}
.hero{
  background:linear-gradient(rgba(255,238,200,.8),rgba(255,238,200,.8)),
             url('https://images.unsplash.com/photo-1495197359483-d092478c170a?q=80&w=1600&auto=format&fit=crop') center/cover no-repeat;
  padding:48px 20px; text-align:center; border-radius:16px; margin-bottom:28px;
}
.hero h1{margin:0 0 10px;font-weight:700;font-size:26px}
.hero p{margin:6px auto 0;max-width:800px;color:#384150;font-size:14px}

.tabs{display:flex;gap:6px;justify-content:center;margin:16px 0 0}
.tab{
  appearance:none;border:0;background:#e9fafb;color:#11757a;
  padding:10px 14px;border-radius:8px;cursor:pointer;font-weight:600;
  transition:.2s box-shadow,.2s background,.2s transform;text-decoration:none
}
.tab:hover{transform:translateY(-1px)}
.tab.active{background:var(--cyan);color:#fff;box-shadow:var(--shadow)}

.card{background:var(--card); box-shadow:var(--shadow); border-radius:16px; padding:20px; margin:24px auto 0; max-width:720px}
.card h2{margin:6px 0 2px;font-size:18px}
.sub{color:var(--muted);font-size:13px;margin:0 0 14px}

.row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media (max-width:720px){.row{grid-template-columns:1fr}}

.label{font-size:13px;color:#374151;margin:14px 0 6px;font-weight:600}

.toggle{
  display:inline-flex;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden
}
.toggle button{
  padding:10px 14px;border:0;background:#f3f4f6;color:#374151;font-weight:600;cursor:pointer
}
.toggle button.active{background:var(--cyan);color:#fff}

.amounts{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
@media (max-width:640px){.amounts{grid-template-columns:repeat(2,1fr)}}
.amount-btn{
  padding:12px;border:2px solid #e5e7eb;border-radius:10px;background:#fff;cursor:pointer;
  font-weight:700;text-align:center
}
.amount-btn.active{border-color:var(--cyan);box-shadow:var(--ring)}
.amount-input{display:flex;gap:8px}
.amount-input .peso{display:flex;align-items:center;justify-content:center;padding:0 10px;background:#f3f4f6;border-radius:10px;font-weight:700}
.amount-input input{
  flex:1;padding:12px;border:2px solid #e5e7eb;border-radius:10px;font-size:16px
}
.help{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:12px;margin-top:10px}

.payment{display:flex;gap:12px;flex-wrap:wrap}
.pay{flex:1;min-width:140px;border:2px solid #e5e7eb;border-radius:12px;padding:12px;display:flex;align-items:center;gap:10px;cursor:pointer}
.pay input{accent-color:var(--cyan)}
.pay strong{font-size:14px}

.actions{display:flex;justify-content:flex-start;margin-top:16px}
.btn{
  background:var(--yellow);color:#1f2937;border:0;border-radius:999px;padding:12px 22px;
  font-weight:800;cursor:pointer;transition:.2s transform,.2s box-shadow
}
.btn:hover{transform:translateY(-1px);box-shadow:var(--shadow)}

.note{font-size:12px;color:var(--muted);margin-top:8px}
.receipt{background:#ecfeff;border:1px dashed var(--cyan);padding:18px;border-radius:12px;margin-top:18px}
hr.soft{border:0;border-top:1px dashed #e5e7eb;margin:18px 0}
</style>
</head>
<body>

<div class="container">
  <!-- Header / Intro -->
  <div class="hero">
    <h1>Thank you for supporting Matthews Home Group Foundation!</h1>
    <p>Your generosity helps us provide compassionate care and programs for children and families in need.
       Choose a donation type below.</p>

    <div class="tabs">
      <a class="tab <?php echo $type==='donate'?'active':'';?>" href="?type=donate">Donate</a>
      <a class="tab <?php echo $type==='home'?'active':'';?>" href="?type=home">Donate for Home Building</a>
      <a class="tab <?php echo $type==='apparel'?'active':'';?>" href="?type=apparel">Purchase an Apparel</a>
    </div>
  </div>

  <!-- Donation Card -->
  <div class="card">
    <h2><?php echo htmlspecialchars($types[$type]); ?></h2>
    <p class="sub">Please select your preferred amount and payment method.</p>

    <?php if($submitted): ?>
      <div class="receipt">
        <strong>Donation Summary</strong>
        <hr class="soft">
        <div><b>Type:</b> <?php echo htmlspecialchars($receipt['type']); ?></div>
        <div><b>Frequency:</b> <?php echo ($receipt['frequency']==='monthly'?'Monthly':'One-Time'); ?></div>
        <div><b>Amount:</b> ₱<?php echo $receipt['amount']; ?></div>
        <div><b>Payment:</b> <?php echo strtoupper($receipt['payment']); ?></div>
        <?php if($receipt['name']): ?><div><b>Donor:</b> <?php echo htmlspecialchars($receipt['name']); ?> (<?php echo htmlspecialchars($receipt['email']); ?>)</div><?php endif; ?>
        <p class="note">Note: This is a demo confirmation. Hook up your **Cash** workflow and **Maya API** here for real payments.</p>
      </div>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="donation_type" value="<?php echo $type; ?>">
      <div class="label">Frequency</div>
      <div class="toggle" id="freqToggle">
        <button type="button" data-val="one-time" class="active">One-Time</button>
        <button type="button" data-val="monthly">Monthly</button>
      </div>
      <input type="hidden" name="frequency" id="frequency" value="one-time">

      <div class="label">Amount (PHP)</div>
      <div class="amounts" id="amountButtons">
        <button type="button" class="amount-btn" data-amt="200">₱200</button>
        <button type="button" class="amount-btn" data-amt="500">₱500</button>
        <button type="button" class="amount-btn" data-amt="100">₱100</button>
        <div class="amount-input">
          <div class="peso">₱</div>
          <input type="number" min="1" step="1" placeholder="Other amount" id="amountOther">
        </div>
      </div>
      <input type="hidden" name="amount" id="amount" value="">

      <div class="help">Tip: Click a quick amount or enter any amount you prefer.</div>

      <div class="label">Donor Info (optional)</div>
      <div class="row">
        <input name="donor_name" placeholder="Full Name" />
        <input name="donor_email" placeholder="Email Address" type="email" />
      </div>

      <div class="label">Payment Method</div>
      <div class="payment">
        <label class="pay">
          <input type="radio" name="payment_method" value="cash" checked />
          <strong>Cash</strong>
        </label>
        <label class="pay">
          <input type="radio" name="payment_method" value="maya" />
          <strong>Maya</strong>
        </label>
      </div>
      <p class="note">For Maya integration, send the API credentials later; wire the submit handler to create a charge/session.</p>

      <div class="actions">
        <button class="btn" type="submit">CONTINUE</button>
      </div>
    </form>
  </div>
</div>

<script>
// Frequency toggle
const freqToggle = document.getElementById('freqToggle');
const freqHidden = document.getElementById('frequency');
freqToggle.querySelectorAll('button').forEach(btn=>{
  btn.addEventListener('click',()=>{
    freqToggle.querySelectorAll('button').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    freqHidden.value = btn.dataset.val;
  });
});

// Amount selection
const amountBtns = document.querySelectorAll('.amount-btn');
const amountHidden = document.getElementById('amount');
const amountOther = document.getElementById('amountOther');

function selectAmount(val){
  amountBtns.forEach(b=>b.classList.remove('active'));
  if (val) amountHidden.value = val;
}

amountBtns.forEach(btn=>{
  btn.addEventListener('click',()=>{
    selectAmount(btn.dataset.amt);
    btn.classList.add('active');
    amountOther.value='';
  });
});
amountOther.addEventListener('input',()=>{
  amountBtns.forEach(b=>b.classList.remove('active'));
  amountHidden.value = amountOther.value;
});
</script>

</body>
</html>
