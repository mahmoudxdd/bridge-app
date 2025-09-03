<?php

require_once 'vendor/autoload.php';

use App\Entity\Bureau;
use App\Service\PdfGenerationService;

echo "Testing PDF Generation Service...\n";

// Create a test bureau
$bureau = new Bureau();
$bureau->setName('Bureau Central Test');
$bureau->setCode('BCT001');
$bureau->setAddress('123 Avenue Habib Bourguiba');

// Create test declaration data
$declarationData = [
    'declaration_period' => '08/2025',
    'bureau_code' => 'BCT001',
    'id' => 1
];

// Test 1: PDF with operations
echo "\nTest 1: Generating PDF with operations...\n";

$operations = [
    [
        'operation_type' => 'A0',
        'currency_code' => 'USD',
        'currency_amount' => '1000.00',
        'exchange_rate' => '3.1500',
        'dinar_counter_value' => '3150.00',
        'amount_tnd' => '3150.00',
        'operation_date' => '2025-08-15',
        'client_last_name' => 'MARTIN',
        'client_first_name' => 'Jean',
        'client_cin' => 'Passeport'
    ],
    [
        'operation_type' => 'V0',
        'currency_code' => 'EUR',
        'currency_amount' => '500.00',
        'exchange_rate' => '3.4500',
        'dinar_counter_value' => '1725.00',
        'amount_tnd' => '1725.00',
        'operation_date' => '2025-08-16',
        'client_last_name' => 'BEN AHMED',
        'client_first_name' => 'Mohamed',
        'client_cin' => '12345678'
    ],
    [
        'operation_type' => 'A0',
        'currency_code' => 'EUR',
        'currency_amount' => '800.00',
        'exchange_rate' => '3.4200',
        'dinar_counter_value' => '2736.00',
        'amount_tnd' => '2736.00',
        'operation_date' => '2025-08-17',
        'client_last_name' => 'JEMLI',
        'client_first_name' => 'Fatma',
        'client_cin' => '87654321'
    ]
];

try {
    $pdfService = new PdfGenerationService();
    $pdfContent = $pdfService->generateDeclarationPdf($declarationData, $operations, $bureau);
    
    if (!empty($pdfContent) && str_starts_with($pdfContent, '%PDF')) {
        echo "✓ PDF generated successfully with operations\n";
        echo "  PDF size: " . strlen($pdfContent) . " bytes\n";
        echo "  Operations included: " . count($operations) . "\n";
        
        // Save test PDF
        file_put_contents('test_with_operations.pdf', $pdfContent);
        echo "  Test PDF saved as: test_with_operations.pdf\n";
    } else {
        echo "✗ PDF generation failed - invalid content\n";
    }
} catch (Exception $e) {
    echo "✗ PDF generation failed with error: " . $e->getMessage() . "\n";
}

// Test 2: PDF with no operations
echo "\nTest 2: Generating PDF with no operations...\n";

try {
    $emptyOperations = [];
    $pdfContent = $pdfService->generateDeclarationPdf($declarationData, $emptyOperations, $bureau);
    
    if (!empty($pdfContent) && str_starts_with($pdfContent, '%PDF')) {
        echo "✓ PDF generated successfully with no operations\n";
        echo "  PDF size: " . strlen($pdfContent) . " bytes\n";
        echo "  Operations included: " . count($emptyOperations) . "\n";
        
        // Save test PDF
        file_put_contents('test_no_operations.pdf', $pdfContent);
        echo "  Test PDF saved as: test_no_operations.pdf\n";
    } else {
        echo "✗ PDF generation failed - invalid content\n";
    }
} catch (Exception $e) {
    echo "✗ PDF generation failed with error: " . $e->getMessage() . "\n";
}

echo "\nPDF Generation Test Complete!\n";
echo "Check the generated PDF files to verify that operation details are included.\n";
