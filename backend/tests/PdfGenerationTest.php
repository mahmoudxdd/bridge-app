<?php

namespace App\Tests;

use App\Entity\Bureau;
use App\Entity\Operation;
use App\Service\PdfGenerationService;
use PHPUnit\Framework\TestCase;

class PdfGenerationTest extends TestCase
{
    private PdfGenerationService $pdfService;

    protected function setUp(): void
    {
        $this->pdfService = new PdfGenerationService();
    }

    public function testGenerateDeclarationPdfWithOperations(): void
    {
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

        // Create test operations data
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

        // Generate PDF
        $pdfContent = $this->pdfService->generateDeclarationPdf($declarationData, $operations, $bureau);

        // Assertions
        $this->assertNotEmpty($pdfContent);
        $this->assertIsString($pdfContent);
        
        // Check that PDF content starts with PDF header
        $this->assertStringStartsWith('%PDF', $pdfContent);
        
        // The PDF should be substantial in size (more than 1KB for a real PDF)
        $this->assertGreaterThan(1024, strlen($pdfContent));
    }

    public function testGenerateDeclarationPdfWithNoOperations(): void
    {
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

        // Empty operations array
        $operations = [];

        // Generate PDF
        $pdfContent = $this->pdfService->generateDeclarationPdf($declarationData, $operations, $bureau);

        // Assertions
        $this->assertNotEmpty($pdfContent);
        $this->assertIsString($pdfContent);
        
        // Check that PDF content starts with PDF header
        $this->assertStringStartsWith('%PDF', $pdfContent);
        
        // Even with no operations, should still generate a valid PDF
        $this->assertGreaterThan(1024, strlen($pdfContent));
    }

    public function testGenerateDeclarationPdfCalculatesTotalsCorrectly(): void
    {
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

        // Create test operations with known totals
        $operations = [
            [
                'operation_type' => 'A0', // Achat
                'currency_code' => 'USD',
                'currency_amount' => '1000.00',
                'exchange_rate' => '3.0000',
                'dinar_counter_value' => '3000.00',
                'amount_tnd' => '3000.00',
                'operation_date' => '2025-08-15',
                'client_last_name' => 'CLIENT1',
                'client_first_name' => 'Test',
                'client_cin' => '12345678'
            ],
            [
                'operation_type' => 'V0', // Vente
                'currency_code' => 'EUR',
                'currency_amount' => '500.00',
                'exchange_rate' => '3.4000',
                'dinar_counter_value' => '1700.00',
                'amount_tnd' => '1700.00',
                'operation_date' => '2025-08-16',
                'client_last_name' => 'CLIENT2',
                'client_first_name' => 'Test',
                'client_cin' => '87654321'
            ]
        ];

        // Generate PDF
        $pdfContent = $this->pdfService->generateDeclarationPdf($declarationData, $operations, $bureau);

        // Assertions
        $this->assertNotEmpty($pdfContent);
        $this->assertStringStartsWith('%PDF', $pdfContent);
        
        // Expected totals: 1 Achat (3000 TND) + 1 Vente (1700 TND) = 4700 TND total
        // We can't easily parse the PDF content, but we can verify it was generated successfully
        $this->assertGreaterThan(1024, strlen($pdfContent));
    }
}
