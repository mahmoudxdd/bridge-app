<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Controller\BctValidationController;
use App\Applications\BctValidationApp\ValidateDeclarationAction;
use App\Applications\BctValidationApp\Services\DeclarationFormatAdapter;
use Symfony\Component\HttpFoundation\Request;
use Psr\Log\NullLogger;

echo "=== Test BCT 2025 Validation ===\n\n";

try {
    // Read the test JSON file
    $jsonContent = file_get_contents(__DIR__ . '/../examples/simple-test.json');
    if (!$jsonContent) {
        echo "❌ Could not read test file\n";
        exit(1);
    }

    echo "✅ Test file loaded\n";
    echo "📄 Content preview: " . substr($jsonContent, 0, 200) . "...\n\n";

    // Parse JSON
    $data = json_decode($jsonContent, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "❌ JSON parsing error: " . json_last_error_msg() . "\n";
        exit(1);
    }

    echo "✅ JSON parsed successfully\n";
    echo "📊 Operations count: " . count($data['operations']) . "\n";
    echo "📅 Declaration period: " . $data['declaration_period'] . "\n\n";

    // Test the validation logic directly
    echo "🔍 Testing validation logic...\n";

    // Check date format
    $operationDate = $data['operations'][0]['detail']['operation_date'];
    echo "📅 Operation date: $operationDate\n";
    
    if (preg_match('/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2}:\d{2}$/', $operationDate)) {
        echo "✅ Date format is valid (BCT 2025 format)\n";
    } else {
        echo "❌ Date format is invalid\n";
    }

    // Check operation type
    $operationType = $data['operations'][0]['detail']['operation_type'];
    echo "🔧 Operation type: $operationType\n";
    
    $validTypes = ['A0', 'A1', 'A2', 'V0', 'V1', 'V2', 'V3'];
    if (in_array($operationType, $validTypes)) {
        echo "✅ Operation type is valid\n";
    } else {
        echo "❌ Operation type is invalid\n";
    }

    // Check required fields for A0
    if ($operationType === 'A0') {
        echo "🔍 Checking A0 specific fields...\n";
        $requiredFields = ['exchange_rate', 'dinar_counter_value', 'operation_nature_code_av', 'purchase_voucher_number'];
        
        foreach ($requiredFields as $field) {
            if (!empty($data['operations'][0]['detail'][$field])) {
                echo "✅ $field: " . $data['operations'][0]['detail'][$field] . "\n";
            } else {
                echo "❌ Missing $field\n";
            }
        }
    }

    echo "\n🎯 Test completed successfully!\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "📍 File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
