<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests de validation pour les règles BCT 2025
 */
class BCT2025ValidationTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    /**
     * Test de validation d'une opération A0 complète selon BCT 2025
     */
    public function testValidateA0OperationBCT2025(): void
    {
        $validA0Data = [
            'declaration_period' => '07/2024',
            'bureau_code' => '1234',
            'operations' => [
                [
                    'header' => [
                        'record_type' => 'E',
                        'office_id' => '1234',
                        'declaration_period' => '07/2024',
                        'counter_value_dinars' => '47856.34',
                        'number_of_entries' => '7'
                    ],
                    'detail' => [
                        'record_type' => 'D',
                        'bureau_identifier' => '1234',
                        'cashier_id' => 'CAISSIER01',
                        'operation_date' => '15/07/2024 14:30:52',
                        'currency_amount' => '1000.00',
                        'currency_code' => '840', // USD
                        'currency_denominations' => '100*5+50*2+20*1',
                        'exchange_rate' => '3.150',
                        'dinar_counter_value' => '3150.00',
                        'operation_type' => 'A0',
                        'operation_nature_code_av' => '1', // Achat auprès non-résident
                        'operation_nature_code_bp' => '0520', // Voyages personnels
                        'client_identifier_type' => 'E', // Passeport
                        'client_identifier_code' => 'AB1234567',
                        'client_last_name' => 'Martin',
                        'client_first_name' => 'Jean',
                        'client_nationality' => 'Française',
                        'country_of_origin_code' => '250', // France
                        'purchase_voucher_number' => 'BCH240715001'
                    ]
                ]
            ]
        ];

        $this->client->request(
            'POST',
            '/api/bct/test-validate',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($validA0Data)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['is_valid']);
        $this->assertEmpty($responseData['errors']);
    }

    /**
     * Test de validation d'une opération V0 complète selon BCT 2025
     */
    public function testValidateV0OperationBCT2025(): void
    {
        $validV0Data = [
            'declaration_period' => '07/2024',
            'bureau_code' => '1234',
            'operations' => [
                [
                    'header' => [
                        'record_type' => 'E',
                        'office_id' => '1234',
                        'declaration_period' => '07/2024',
                        'counter_value_dinars' => '47856.34',
                        'number_of_entries' => '7'
                    ],
                    'detail' => [
                        'record_type' => 'D',
                        'bureau_identifier' => '1234',
                        'cashier_id' => 'CAISSIER01',
                        'operation_date' => '17/07/2024 16:15:30',
                        'currency_amount' => '500.00',
                        'currency_code' => '978', // EUR
                        'currency_denominations' => '100*3+50*4',
                        'exchange_rate' => '3.450',
                        'dinar_counter_value' => '1725.00',
                        'operation_type' => 'V0',
                        'operation_nature_code_av' => '8', // Vente à non-résident (reconversion)
                        'operation_nature_code_bp' => '0520',
                        'client_identifier_type' => 'C', // CIN
                        'client_identifier_code' => '12345678',
                        'client_last_name' => 'Ben Ahmed',
                        'client_first_name' => 'Mohamed',
                        'client_nationality' => 'Tunisienne',
                        'country_of_origin_code' => '788', // Tunisie
                        'sale_voucher_ia' => 'BVT240717001'
                    ]
                ]
            ]
        ];

        $this->client->request(
            'POST',
            '/api/bct/test-validate',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($validV0Data)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['is_valid']);
        $this->assertEmpty($responseData['errors']);
    }

    /**
     * Test de validation d'une opération A1 selon BCT 2025
     */
    public function testValidateA1OperationBCT2025(): void
    {
        $validA1Data = [
            'declaration_period' => '07/2024',
            'bureau_code' => '1234',
            'operations' => [
                [
                    'header' => [
                        'record_type' => 'E',
                        'office_id' => '1234',
                        'declaration_period' => '07/2024',
                        'counter_value_dinars' => '47856.34',
                        'number_of_entries' => '7'
                    ],
                    'detail' => [
                        'record_type' => 'D',
                        'bureau_identifier' => '1234',
                        'cashier_id' => 'CAISSIER01',
                        'operation_date' => '16/07/2024 10:15:00',
                        'currency_amount' => '300.00',
                        'currency_code' => '840', // USD
                        'currency_denominations' => '100*3',
                        'operation_type' => 'A1',
                        'authorized_intermediary_for_domiciliation' => 'IA12',
                        'account_withdrawal_voucher' => 'BCR240716001'
                    ]
                ]
            ]
        ];

        $this->client->request(
            'POST',
            '/api/bct/test-validate',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($validA1Data)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['is_valid']);
        $this->assertEmpty($responseData['errors']);
    }

    /**
     * Test de validation d'une opération V3 selon BCT 2025
     */
    public function testValidateV3OperationBCT2025(): void
    {
        $validV3Data = [
            'declaration_period' => '07/2024',
            'bureau_code' => '1234',
            'operations' => [
                [
                    'header' => [
                        'record_type' => 'E',
                        'office_id' => '1234',
                        'declaration_period' => '07/2024',
                        'counter_value_dinars' => '47856.34',
                        'number_of_entries' => '7'
                    ],
                    'detail' => [
                        'record_type' => 'D',
                        'bureau_identifier' => '1234',
                        'cashier_id' => 'CAISSIER01',
                        'operation_date' => '20/07/2024 16:00:00',
                        'currency_amount' => '200.00',
                        'currency_code' => '978', // EUR
                        'currency_denominations' => '100*2',
                        'operation_type' => 'V3',
                        'emission_voucher_number' => 'BEM240720001',
                        'transaction_reference' => 'TXN240720001'
                    ]
                ]
            ]
        ];

        $this->client->request(
            'POST',
            '/api/bct/test-validate',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($validV3Data)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['is_valid']);
        $this->assertEmpty($responseData['errors']);
    }

    /**
     * Test de génération PDF selon le nouveau format BCT 2025
     */
    public function testGeneratePDFBCT2025(): void
    {
        $testData = [
            'declaration_period' => '07/2024',
            'bureau_code' => '1234',
            'operations' => [
                [
                    'header' => [
                        'record_type' => 'E',
                        'office_id' => '1234',
                        'declaration_period' => '07/2024',
                        'counter_value_dinars' => '47856.34',
                        'number_of_entries' => '7'
                    ],
                    'detail' => [
                        'record_type' => 'D',
                        'bureau_identifier' => '1234',
                        'cashier_id' => 'CAISSIER01',
                        'operation_date' => '15/07/2024 14:30:52',
                        'currency_amount' => '1000.00',
                        'currency_code' => '840',
                        'currency_denominations' => '100*5+50*2+20*1',
                        'exchange_rate' => '3.150',
                        'dinar_counter_value' => '3150.00',
                        'operation_type' => 'A0',
                        'operation_nature_code_av' => '1',
                        'operation_nature_code_bp' => '0520',
                        'client_identifier_type' => 'E',
                        'client_identifier_code' => 'AB1234567',
                        'client_last_name' => 'Martin',
                        'client_first_name' => 'Jean',
                        'client_nationality' => 'Française',
                        'country_of_origin_code' => '250',
                        'purchase_voucher_number' => 'BCH240715001'
                    ]
                ]
            ]
        ];

        $this->client->request(
            'POST',
            '/api/bct/generate-example-pdf',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($testData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        
        // Vérifier que le contenu contient les éléments du nouveau format
        $content = $response->getContent();
        $this->assertStringContainsString('BUREAU DE CHANGE INTERNATIONAL', $content);
        $this->assertStringContainsString('DÉCLARATION MENSUELLE DES OPÉRATIONS DE CHANGE', $content);
        $this->assertStringContainsString('RÉSUMÉ DES OPÉRATIONS', $content);
        $this->assertStringContainsString('DÉTAIL DES OPÉRATIONS', $content);
        $this->assertStringContainsString('TOTAUX DE LA PÉRIODE', $content);
    }

    /**
     * Test de validation des erreurs pour format invalide
     */
    public function testValidationErrorsInvalidFormat(): void
    {
        $invalidData = [
            'declaration_period' => '13/2024', // Mois invalide
            'bureau_code' => '12345', // Trop de chiffres
            'operations' => [
                [
                    'header' => [
                        'record_type' => 'X', // Type invalide
                        'office_id' => '123', // Pas assez de chiffres
                        'declaration_period' => 'invalid',
                        'counter_value_dinars' => '-100', // Négatif
                        'number_of_entries' => '0' // Zéro
                    ],
                    'detail' => [
                        'record_type' => 'Y', // Type invalide
                        'operation_type' => 'XX', // Type invalide
                        'currency_code' => '99', // Code invalide
                        'currency_amount' => '-500' // Négatif
                    ]
                ]
            ]
        ];

        $this->client->request(
            'POST',
            '/api/bct/test-validate',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($invalidData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['is_valid']);
        $this->assertNotEmpty($responseData['errors']);
        
        // Vérifier que les erreurs spécifiques sont détectées
        $errorMessages = array_column($responseData['errors'], 'message');
        $this->assertContains('Format de période invalide', $errorMessages);
        $this->assertContains('Format code bureau invalide', $errorMessages);
    }
}
