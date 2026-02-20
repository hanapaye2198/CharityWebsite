# Production Deployment Checklist

## ✅ Database Configuration
- [x] Updated to production database credentials
- [x] Auto-detects local vs production environment
- [x] Production: `u865638873_donation` database
- [x] Port: 3306 (production)

## ✅ API Configuration
- [x] SurePay API endpoint configured
- [x] API key set: `sp-mattb0fe3f6924f955d8eb7b4fdfc22d6fba1578`
- [x] SSL verification enabled for production
- [x] Error handling and logging added

## ✅ Domain Configuration
- [x] All URLs updated to: `matthewshomefoundation.org`
- [x] Webhook URLs configured correctly
- [x] Meta tags updated

## ⚠️ Things to Verify Before Going Live:

### 1. Database Setup
- [ ] Create `donations` table in production database with these columns:
  - `id` (int, auto_increment, primary key)
  - `donor_name` (varchar(120))
  - `email` (varchar(160))
  - `amount` (decimal(10,2))
  - `payment_method` (varchar(50))
  - `frequency` (enum('one-time','monthly'))
  - `donation_type` (varchar(100))
  - `note` (varchar(255))
  - `created_at` (timestamp)
  - `merchantTransId` (varchar(100))
  - `status` (varchar(20)) - values: 'pending', 'paid', 'failed'

### 2. Webhook Files
- [x] `surepay_webhook.php` - Updated with production DB
- [x] `donation_success.php` - Exists
- [x] `donation_cancel.php` - Exists
- [ ] Test webhook accessibility from SurePay servers

### 3. SSL Certificate
- [ ] Ensure SSL certificate is properly installed on server
- [ ] Test HTTPS access to all pages
- [ ] Verify webhook URLs are accessible via HTTPS

### 4. File Permissions
- [ ] `surepay_log.txt` - Ensure writable (for webhook logging)
- [ ] `webhook_log.txt` - Ensure writable (if using webhook.php)

### 5. API Testing
- [ ] Test GCash payment flow end-to-end
- [ ] Verify webhook receives callbacks
- [ ] Check database updates correctly

### 6. Security
- [ ] Remove or protect `test_api.php` file
- [ ] Ensure database credentials are secure
- [ ] Review error messages (don't expose sensitive info)

## 📝 SQL Script for Production Database

```sql
CREATE TABLE IF NOT EXISTS `donations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `donor_name` varchar(120) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `frequency` enum('one-time','monthly') DEFAULT 'one-time',
  `donation_type` varchar(100) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `merchantTransId` varchar(100) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  PRIMARY KEY (`id`),
  KEY `merchantTransId` (`merchantTransId`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## 🔍 Testing Steps After Deployment

1. **Test Database Connection**
   - Visit donation page
   - Submit a test donation (Cash method)
   - Verify it saves to database

2. **Test GCash Payment**
   - Select GCash payment method
   - Enter amount and submit
   - Should redirect to SurePay checkout
   - Complete or cancel payment
   - Verify webhook updates database

3. **Check Logs**
   - Check `surepay_log.txt` for webhook calls
   - Check PHP error logs for API errors

## ⚠️ Important Notes

- The code auto-detects local vs production based on domain
- SSL verification is enabled for production (secure)
- All webhook URLs must be accessible via HTTPS
- Make sure SurePay has whitelisted your webhook URLs

