<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Service\DeclarationValidationService;

echo "=== Test Full BCT 2025 Validation ===\n\n";

// Load the example file
$testFile = __DIR__ . '/../examples/bct-2025-valid-operations.json';

if (!file_exists($testFile)) {
    echo "❌ Test file not found: $testFile\n";
    exit(1);
}

$jsonContent = file_get_contents($testFile);
$data = json_decode($jsonContent, true);

if (!$data) {
    echo "❌ Failed to parse JSON\n";
    exit(1);
}

echo "✅ Test file loaded\n";
echo "📊 Operations count: " . count($data['operations']) . "\n";
echo "📅 Declaration period: " . $data['declaration_period'] . "\n";
echo "🏢 Bureau code: " . $data['bureau_code'] . "\n\n";

// Initialize validation service
$validationService = new DeclarationValidationService();

// Validate the declaration
$result = $validationService->validateDeclaration($data);

echo "🔍 Validation Results:\n";
echo "==================\n";

if ($result['is_valid']) {
    echo "✅ VALIDATION PASSED!\n";
    echo "📊 Total operations: " . $result['summary']['total_operations'] . "\n";
    echo "⚠️  Total warnings: " . $result['summary']['total_warnings'] . "\n";
    
    if (!empty($result['warnings'])) {
        echo "\n📝 Warnings:\n";
        foreach ($result['warnings'] as $warning) {
            echo "  - Operation " . ($warning['operation_index'] + 1) . ": " . $warning['message'] . "\n";
        }
    }
} else {
    echo "❌ VALIDATION FAILED!\n";
    echo "📊 Total operations: " . $result['summary']['total_operations'] . "\n";
    echo "❌ Total errors: " . $result['summary']['total_errors'] . "\n";
    echo "⚠️  Total warnings: " . $result['summary']['total_warnings'] . "\n";
    
    if (!empty($result['errors'])) {
        echo "\n🚨 Errors:\n";
        foreach ($result['errors'] as $error) {
            echo "  - Operation " . ($error['operation_index'] + 1) . ": " . $error['message'] . "\n";
            echo "    Field: " . $error['field'] . "\n";
            echo "    Fix: " . $error['suggested_fix'] . "\n\n";
        }
    }
}

// Test each operation type
echo "\n🔍 Operation Type Analysis:\n";
echo "==========================\n";

foreach ($data['operations'] as $index => $operation) {
    $operationType = $operation['detail']['operation_type'];
    $hasClientInfo = !empty($operation['detail']['client_last_name']);
    
    echo "Operation " . ($index + 1) . ": $operationType";
    
    if (in_array($operationType, ['A0', 'V0'])) {
        echo " (Direct - Client info required)";
        if ($hasClientInfo) {
            echo " ✅";
        } else {
            echo " ❌ Missing client info";
        }
    } else {
        echo " (Intermediary - Client info optional)";
        if ($hasClientInfo) {
            echo " ✅ Has client info";
        } else {
            echo " ✅ No client info (OK)";
        }
    }
    echo "\n";
}

echo "\n🎯 Test completed!\n";
