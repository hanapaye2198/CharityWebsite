<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="description" content="Thank you for your donation - Matthews Home Group Foundation">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:url" content="https://matthewshomefoundation.org/donation_success.php">
<meta property="og:title" content="Donation Successful - Matthews Home Group Foundation">
<meta property="og:description" content="Thank you for your generous donation! Your support makes a difference.">
<meta property="og:image" content="https://matthewshomefoundation.org/image/logoo.png">

<title>Donation Successful - Matthews Home Group Foundation</title>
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
  --success: #10b981;
  --success-light: #d1fae5;
  --success-dark: #059669;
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
  max-width: 700px;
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

/* --- Success Card --- */
.success-card {
  background: var(--card);
  border-radius: var(--radius-xl);
  box-shadow: var(--card-shadow);
  padding: 50px 40px;
  text-align: center;
  position: relative;
  overflow: hidden;
}

.success-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 5px;
  background: linear-gradient(90deg, var(--success) 0%, var(--primary) 100%);
}

.success-icon {
  width: 120px;
  height: 120px;
  margin: 0 auto 30px;
  background: var(--success-light);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  animation: successPulse 2s ease-in-out infinite;
}

.success-icon::after {
  content: '';
  position: absolute;
  width: 100%;
  height: 100%;
  border-radius: 50%;
  border: 3px solid var(--success);
  animation: ripple 2s ease-out infinite;
}

.success-icon i {
  font-size: 4rem;
  color: var(--success);
  z-index: 1;
  animation: checkmark 0.6s ease-in-out;
}

@keyframes successPulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

@keyframes ripple {
  0% {
    transform: scale(1);
    opacity: 1;
  }
  100% {
    transform: scale(1.5);
    opacity: 0;
  }
}

@keyframes checkmark {
  0% {
    transform: scale(0) rotate(-45deg);
  }
  50% {
    transform: scale(1.2) rotate(0deg);
  }
  100% {
    transform: scale(1) rotate(0deg);
  }
}

.success-title {
  font-size: 2.25rem;
  font-weight: 800;
  margin-bottom: 15px;
  background: linear-gradient(135deg, var(--success) 0%, var(--primary) 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.success-message {
  font-size: 1.15rem;
  color: var(--text-light);
  margin-bottom: 40px;
  line-height: 1.8;
}

/* --- Celebration Elements --- */
.celebration {
  display: flex;
  justify-content: center;
  gap: 10px;
  margin-bottom: 30px;
  font-size: 2rem;
  animation: bounce 1s ease-in-out;
}

.celebration span {
  animation: bounce 1s ease-in-out;
  animation-delay: calc(var(--i) * 0.1s);
}

@keyframes bounce {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-10px);
  }
}

/* --- Action Buttons --- */
.actions {
  display: flex;
  gap: 15px;
  justify-content: center;
  flex-wrap: wrap;
  margin-bottom: 30px;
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
  background: linear-gradient(135deg, var(--success) 0%, var(--success-dark) 100%);
  color: white;
}

.btn-primary:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
}

.btn-secondary {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
}

.btn-secondary:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(43, 185, 191, 0.4);
}

.btn-outline {
  background: white;
  color: var(--text);
  border: 2px solid var(--border);
}

.btn-outline:hover {
  background: #f9fafb;
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}

.btn i {
  font-size: 1.1rem;
}

/* --- Thank You Box --- */
.thank-you-box {
  margin-top: 30px;
  padding: 25px;
  background: linear-gradient(135deg, var(--success-light) 0%, var(--primary-light) 100%);
  border-radius: var(--radius-lg);
  border-left: 4px solid var(--success);
}

.thank-you-box h3 {
  color: var(--success-dark);
  font-size: 1.2rem;
  margin-bottom: 10px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.thank-you-box p {
  margin: 0;
  color: var(--text);
  font-size: 1rem;
  line-height: 1.7;
}

.thank-you-box i {
  color: var(--success);
}

/* --- Impact Message --- */
.impact-message {
  margin-top: 25px;
  padding: 20px;
  background: white;
  border-radius: var(--radius-md);
  border: 2px dashed var(--primary);
}

.impact-message p {
  margin: 0;
  color: var(--text);
  font-size: 0.95rem;
  line-height: 1.6;
  font-style: italic;
}

.impact-message i {
  color: var(--primary);
  margin-right: 8px;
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

  .success-card {
    padding: 40px 25px;
  }

  .success-title {
    font-size: 1.75rem;
  }

  .success-icon {
    width: 100px;
    height: 100px;
    margin-bottom: 25px;
  }

  .success-icon i {
    font-size: 3rem;
  }

  .success-message {
    font-size: 1rem;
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

  .success-card {
    padding: 30px 20px;
  }

  .success-title {
    font-size: 1.5rem;
  }

  .celebration {
    font-size: 1.5rem;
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
  
  <!-- Success Card -->
  <div class="success-card">
    <div class="success-icon">
      <i class="fas fa-check-circle"></i>
    </div>
    
    <div class="celebration">
      <span style="--i: 0">🎉</span>
      <span style="--i: 1">✨</span>
      <span style="--i: 2">💝</span>
    </div>
    
    <h1 class="success-title">Thank You!</h1>
    
    <p class="success-message">
      Your donation has been successfully processed. We are incredibly grateful for your generosity and support. Your contribution will help us continue our mission to provide care and opportunities for children and families in need.
    </p>
    
    <div class="actions">
      <a href="donation.php" class="btn btn-primary">
        <i class="fas fa-heart"></i>
        Donate Again
      </a>
      <a href="index.html" class="btn btn-secondary">
        <i class="fas fa-home"></i>
        Return Home
      </a>
    </div>
    
    <div class="thank-you-box">
      <h3>
        <i class="fas fa-envelope"></i>
        Receipt & Confirmation
      </h3>
      <p>
        A confirmation email with your donation receipt has been sent to your email address. Please check your inbox (and spam folder) for the receipt.
      </p>
    </div>
    
    <div class="impact-message">
      <p>
        <i class="fas fa-quote-left"></i>
        Every donation, no matter the size, creates a ripple of positive change. Thank you for being part of our mission to make a difference in the lives of those who need it most.
      </p>
    </div>
  </div>
  
  <!-- Footer -->
  <div class="footer">
    <p>© <?php echo date('Y'); ?> Matthews Home Group Foundation. All rights reserved.</p>
    <p>For questions about your donation, contact us at <a href="mailto:info@matthewshomefoundation.org">info@matthewshomefoundation.org</a></p>
  </div>
</div>

</body>
</html>
