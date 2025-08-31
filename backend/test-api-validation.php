<?php

echo "=== Test API Validation Endpoint ===\n\n";

// Load the example file
$testFile = __DIR__ . '/../examples/bct-2025-valid-operations.json';

if (!file_exists($testFile)) {
    echo "❌ Test file not found: $testFile\n";
    exit(1);
}

$jsonContent = file_get_contents($testFile);
echo "✅ Test file loaded\n";

// Test the API endpoint
$ch = curl_init('http://localhost:8000/api/bct-validation/test');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonContent);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "🌐 API Test Results:\n";
echo "==================\n";

if ($error) {
    echo "❌ cURL Error: $error\n";
    echo "💡 Make sure the development server is running: php -S localhost:8000 -t public\n";
    exit(1);
}

echo "📡 HTTP Code: $httpCode\n";

if ($httpCode === 200) {
    echo "✅ API Request Successful!\n\n";
    
    $result = json_decode($response, true);
    
    if ($result) {
        echo "📊 Validation Result:\n";
        echo "Valid: " . ($result['is_valid'] ? '✅ YES' : '❌ NO') . "\n";
        
        if (isset($result['summary'])) {
            echo "Total Operations: " . $result['summary']['total_operations'] . "\n";
            echo "Total Errors: " . $result['summary']['total_errors'] . "\n";
            echo "Total Warnings: " . $result['summary']['total_warnings'] . "\n";
        }
        
        if (!empty($result['errors'])) {
            echo "\n🚨 Errors:\n";
            foreach ($result['errors'] as $error) {
                echo "  - Operation " . ($error['operation_index'] + 1) . ": " . $error['message'] . "\n";
            }
        } else {
            echo "\n✅ No validation errors found!\n";
        }
        
        if (!empty($result['warnings'])) {
            echo "\n⚠️ Warnings:\n";
            foreach ($result['warnings'] as $warning) {
                echo "  - Operation " . ($warning['operation_index'] + 1) . ": " . $warning['message'] . "\n";
            }
        }
    } else {
        echo "❌ Failed to parse API response\n";
        echo "Raw response: $response\n";
    }
} else {
    echo "❌ API Request Failed\n";
    echo "Response: $response\n";
}

echo "\n🎯 Test completed!\n";
