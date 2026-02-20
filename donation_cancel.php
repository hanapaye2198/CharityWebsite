<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="description" content="Payment cancelled - Matthews Home Group Foundation">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:url" content="https://matthewshomefoundation.org/donation_cancel.php">
<meta property="og:title" content="Payment Cancelled - Matthews Home Group Foundation">
<meta property="og:description" content="Your payment was cancelled. You can try again anytime.">
<meta property="og:image" content="https://matthewshomefoundation.org/image/logoo.png">

<title>Payment Cancelled - Matthews Home Group Foundation</title>
<link rel="icon" type="image/x-icon" href="image/logoo.ico">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* --- Modern CSS Variables --- */
:root {
  --primary: #2bb9bf;
  --primary-dark: #20a7ad;
  --primary-light: #e9fafb;
  --accent: #ffd85a;
  --accent-dark: #f5c931;
  --bg: #faf7f0;
  --bg-gradient: linear-gradient(135deg, #faf7f0 0%, #f0f7fa 100%);
  --text: #1a1a1a;
  --text-light: #6b7280;
  --card: #ffffff;
  --card-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
  --border: #e5e7eb;
  --warning: #f59e0b;
  --warning-light: #fef3c7;
  --danger: #ef4444;
  --radius-sm: 8px;
  --radius-md: 12px;
  --radius-lg: 16px;
  --radius-xl: 24px;
  --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* --- Base Styles --- */
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

html {
  scroll-behavior: smooth;
}

body {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
  color: var(--text);
  background: var(--bg-gradient);
  line-height: 1.6;
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.container {
  max-width: 600px;
  width: 100%;
  margin: 0 auto;
}

/* --- Header & Navigation --- */
.header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 30px;
}

.logo {
  display: flex;
  align-items: center;
  gap: 12px;
  text-decoration: none;
  color: var(--text);
  font-weight: 700;
  font-size: 1.25rem;
}

.logo-img {
  height: 40px;
  width: auto;
}

.back-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  background: white;
  color: var(--text);
  text-decoration: none;
  border-radius: var(--radius-md);
  font-weight: 600;
  transition: var(--transition);
  border: 1px solid var(--border);
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
}

.back-btn:hover {
  background: #f9fafb;
  transform: translateX(-3px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
}

.back-btn i {
  font-size: 0.9rem;
}

/* --- Status Card --- */
.status-card {
  background: var(--card);
  border-radius: var(--radius-xl);
  box-shadow: var(--card-shadow);
  padding: 50px 40px;
  text-align: center;
  position: relative;
  overflow: hidden;
}

.status-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 5px;
  background: linear-gradient(90deg, var(--warning) 0%, var(--danger) 100%);
}

.status-icon {
  width: 100px;
  height: 100px;
  margin: 0 auto 30px;
  background: var(--warning-light);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  animation: pulse 2s ease-in-out infinite;
}

.status-icon i {
  font-size: 3.5rem;
  color: var(--warning);
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
    box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.4);
  }
  50% {
    transform: scale(1.05);
    box-shadow: 0 0 0 20px rgba(245, 158, 11, 0);
  }
}

.status-title {
  font-size: 2rem;
  font-weight: 800;
  margin-bottom: 15px;
  color: var(--text);
}

.status-message {
  font-size: 1.1rem;
  color: var(--text-light);
  margin-bottom: 40px;
  line-height: 1.8;
}

/* --- Action Buttons --- */
.actions {
  display: flex;
  gap: 15px;
  justify-content: center;
  flex-wrap: wrap;
}

.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 16px 32px;
  border-radius: 50px;
  font-weight: 700;
  font-size: 1rem;
  text-decoration: none;
  transition: var(--transition);
  border: none;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.btn-primary {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
}

.btn-primary:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(43, 185, 191, 0.4);
}

.btn-secondary {
  background: white;
  color: var(--text);
  border: 2px solid var(--border);
}

.btn-secondary:hover {
  background: #f9fafb;
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.btn i {
  font-size: 1.1rem;
}

/* --- Info Box --- */
.info-box {
  margin-top: 30px;
  padding: 20px;
  background: var(--primary-light);
  border-radius: var(--radius-md);
  border-left: 4px solid var(--primary);
}

.info-box p {
  margin: 0;
  color: var(--text);
  font-size: 0.95rem;
  line-height: 1.6;
}

.info-box i {
  color: var(--primary);
  margin-right: 10px;
}

/* --- Footer --- */
.footer {
  text-align: center;
  margin-top: 40px;
  padding-top: 30px;
  border-top: 1px solid var(--border);
  color: var(--text-light);
  font-size: 0.9rem;
}

.footer a {
  color: var(--primary);
  text-decoration: none;
}

.footer a:hover {
  text-decoration: underline;
}

/* --- Responsive Design --- */
@media (max-width: 768px) {
  .header {
    flex-direction: column;
    gap: 15px;
    align-items: flex-start;
  }

  .status-card {
    padding: 40px 25px;
  }

  .status-title {
    font-size: 1.75rem;
  }

  .status-icon {
    width: 80px;
    height: 80px;
    margin-bottom: 25px;
  }

  .status-icon i {
    font-size: 2.5rem;
  }

  .actions {
    flex-direction: column;
  }

  .btn {
    width: 100%;
  }
}

@media (max-width: 480px) {
  body {
    padding: 15px;
  }

  .status-card {
    padding: 30px 20px;
  }

  .status-title {
    font-size: 1.5rem;
  }

  .status-message {
    font-size: 1rem;
  }
}
</style>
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
  
  <!-- Status Card -->
  <div class="status-card">
    <div class="status-icon">
      <i class="fas fa-times-circle"></i>
    </div>
    
    <h1 class="status-title">Payment Cancelled</h1>
    
    <p class="status-message">
      Your payment transaction has been cancelled. No charges have been made to your account.
    </p>
    
    <div class="actions">
      <a href="donation.php" class="btn btn-primary">
        <i class="fas fa-redo"></i>
        Try Again
      </a>
      <a href="index.html" class="btn btn-secondary">
        <i class="fas fa-home"></i>
        Return Home
      </a>
    </div>
    
    <div class="info-box">
      <p>
        <i class="fas fa-info-circle"></i>
        If you experienced any issues during the payment process, please feel free to contact us for assistance.
      </p>
    </div>
  </div>
  
  <!-- Footer -->
  <div class="footer">
    <p>© <?php echo date('Y'); ?> Matthews Home Group Foundation. All rights reserved.</p>
    <p>For assistance, contact us at <a href="mailto:info@matthewshomefoundation.org">info@matthewshomefoundation.org</a></p>
  </div>
</div>

</body>
</html>
