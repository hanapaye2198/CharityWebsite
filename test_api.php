<?php
/**
 * SurePay API Test Script
 * This script tests the SurePay API connection and configuration
 */

echo "<h1>SurePay API Test</h1>";
echo "<pre>";

// Check PHP requirements
echo "=== PHP Requirements ===\n";
echo "PHP Version: " . phpversion() . "\n";
echo "cURL enabled: " . (function_exists('curl_init') ? '✓ Yes' : '✗ No') . "\n";
echo "JSON enabled: " . (function_exists('json_encode') ? '✓ Yes' : '✗ No') . "\n";
echo "OpenSSL enabled: " . (function_exists('openssl_encrypt') ? '✓ Yes' : '✗ No') . "\n";
echo "\n";

// API Configuration
$apiUrl = "https://payment-master-v1.surepay-prod.com/surepay/v1/create-order";
$apiKey = "sp-mattb0fe3f6924f955d8eb7b4fdfc22d6fba1578";
$merchantCode = "MATTHEWS2025";
$merchantName = "MATTHEWS";

echo "=== API Configuration ===\n";
echo "API URL: $apiUrl\n";
echo "Merchant Code: $merchantCode\n";
echo "Merchant Name: $merchantName\n";
echo "API Key: " . substr($apiKey, 0, 10) . "..." . substr($apiKey, -10) . "\n";
echo "\n";

// Test 1: Check if API endpoint is reachable
echo "=== Test 1: API Endpoint Connectivity ===\n";
$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_NOBODY, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($httpCode > 0) {
    echo "✓ API endpoint is reachable (HTTP $httpCode)\n";
} else {
    echo "✗ Cannot reach API endpoint\n";
    if ($curlError) {
        echo "  Error: $curlError\n";
    }
}
echo "\n";

// Test 2: Test API call with minimal payload
echo "=== Test 2: API Call Test ===\n";
$testMerchantTransId = "test_" . uniqid();
$testPayload = [
    "req_name" => "order",
    "merchantCode" => $merchantCode,
    "merchantName" => $merchantName,
    "order" => [
        "merchantTransId" => $testMerchantTransId,
        "merchantTransType" => "CASHIER_ORDER",
        "orderMemo" => "API Test",
        "orderTitle" => "API Test Order",
        "seller" => [
            "userId" => "",
            "externalUserId" => "SurePay MerchantID",
            "externalUserType" => "SurePay Merchant"
        ],
        "buyer" => [
            "userId" => "",
            "externalUserId" => "Test Donor",
            "externalUserType" => "Donor"
        ],
        "orderAmount" => [
            "currency" => "PHP",
            "value" => 100.00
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
        ],
        [
            "type" => "WEBHOOK",
            "url" => "https://matthewshomefoundation.org/surepay_webhook.php"
        ]
    ]
];

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testPayload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "surepaykey: $apiKey"
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
$curlInfo = curl_getinfo($ch);
curl_close($ch);

echo "Request Payload:\n";
echo json_encode($testPayload, JSON_PRETTY_PRINT) . "\n\n";

echo "Response HTTP Code: $httpCode\n";
if ($curlError) {
    echo "cURL Error: $curlError\n";
}
echo "\n";

echo "Response Body:\n";
if ($response) {
    $responseData = json_decode($response, true);
    if ($responseData) {
        echo json_encode($responseData, JSON_PRETTY_PRINT) . "\n\n";
        
        if (isset($responseData["checkoutUrl"])) {
            echo "✓ SUCCESS: API returned checkout URL\n";
            echo "Checkout URL: " . $responseData["checkoutUrl"] . "\n";
        } else if (isset($responseData["code"]) || isset($responseData["message"])) {
            echo "⚠ API Response (may indicate error):\n";
            if (isset($responseData["code"])) {
                echo "  Code: " . $responseData["code"] . "\n";
            }
            if (isset($responseData["message"])) {
                echo "  Message: " . $responseData["message"] . "\n";
            }
            if (isset($responseData["error"])) {
                echo "  Error: " . $responseData["error"] . "\n";
            }
        } else {
            echo "⚠ Unexpected response format\n";
        }
    } else {
        echo "Raw Response: $response\n";
        echo "⚠ Response is not valid JSON\n";
    }
} else {
    echo "✗ No response received\n";
}

echo "\n";

// Test 3: Check webhook file exists
echo "=== Test 3: Webhook Files Check ===\n";
$webhookFiles = [
    'surepay_webhook.php',
    'donation_success.php',
    'donation_cancel.php'
];

foreach ($webhookFiles as $file) {
    if (file_exists($file)) {
        echo "✓ $file exists\n";
    } else {
        echo "✗ $file is missing\n";
    }
}

echo "\n";

// Test 4: Database connection
echo "=== Test 4: Database Connection ===\n";
$host = "127.0.0.1:4306";
$user = "root";
$pass = "";
$dbname = "donations_db";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    echo "✗ Database connection failed: " . $conn->connect_error . "\n";
} else {
    echo "✓ Database connection successful\n";
    
    // Check if donations table exists
    $result = $conn->query("SHOW TABLES LIKE 'donations'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Donations table exists\n";
        
        // Check table structure
        $result = $conn->query("DESCRIBE donations");
        if ($result) {
            echo "  Table columns:\n";
            while ($row = $result->fetch_assoc()) {
                echo "    - " . $row['Field'] . " (" . $row['Type'] . ")\n";
            }
        }
    } else {
        echo "✗ Donations table does not exist\n";
    }
    $conn->close();
}

echo "\n";
echo "=== Test Complete ===\n";
echo "</pre>";
?>

