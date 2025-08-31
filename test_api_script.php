<?php

/**
 * Script de test automatisé pour toutes les APIs Bridge App
 * Usage: php test_api_script.php
 */

class BridgeApiTester
{
    private string $baseUrl;
    private string $jwtToken = '';
    private array $testResults = [];

    public function __construct(string $baseUrl = 'http://localhost:8000')
    {
        $this->baseUrl = $baseUrl;
    }

    public function runAllTests(): void
    {
        echo "🚀 Démarrage des tests API Bridge App\n";
        echo "Base URL: {$this->baseUrl}\n\n";

        // 1. Tests de base (sans auth)
        $this->testHealthCheck();
        $this->testGetReferentials();

        // 2. Tests d'authentification
        $this->testLogin();
        if ($this->jwtToken) {
            $this->testGetCurrentUser();
        }

        // 3. Tests BCT Validation
        $this->testBctValidation();

        // 4. Tests avec authentification
        if ($this->jwtToken) {
            $this->testMonthlyDeclarations();
            $this->testOperations();
            $this->testFileValidation();
        }

        // Résumé des résultats
        $this->printSummary();
    }

    private function testHealthCheck(): void
    {
        echo "🔍 Test Health Check...\n";
        $response = $this->makeRequest('GET', '/api/bct/health');
        
        if ($response && isset($response['status']) && $response['status'] === 'healthy') {
            $this->addResult('Health Check', true, 'Service en ligne');
        } else {
            $this->addResult('Health Check', false, 'Service indisponible');
        }
    }

    private function testGetReferentials(): void
    {
        echo "📚 Test Get Referentials...\n";
        $response = $this->makeRequest('GET', '/api/bct/referentials');
        
        if ($response && isset($response['success']) && $response['success']) {
            $this->addResult('Get Referentials', true, 'Référentiels récupérés');
        } else {
            $this->addResult('Get Referentials', false, 'Erreur référentiels');
        }
    }

    private function testLogin(): void
    {
        echo "🔐 Test Login...\n";
        $data = [
            'username' => 'admin',
            'password' => 'admin123'
        ];
        
        $response = $this->makeRequest('POST', '/api/auth/login', $data);
        
        if ($response && isset($response['success']) && $response['success']) {
            $this->jwtToken = $response['data']['token'];
            $this->addResult('Login', true, 'Connexion réussie');
        } else {
            $this->addResult('Login', false, 'Échec connexion');
        }
    }

    private function testGetCurrentUser(): void
    {
        echo "👤 Test Get Current User...\n";
        $response = $this->makeRequest('GET', '/api/auth/me', null, [
            'Authorization: Bearer ' . $this->jwtToken
        ]);
        
        if ($response && isset($response['success']) && $response['success']) {
            $this->addResult('Get Current User', true, 'Utilisateur récupéré');
        } else {
            $this->addResult('Get Current User', false, 'Erreur utilisateur');
        }
    }

    private function testBctValidation(): void
    {
        echo "✅ Test BCT Validation...\n";
        $data = [
            'bureau_id' => 'BC001',
            'declaration_period' => '202501',
            'operations' => [
                [
                    'operation_type' => 'A0',
                    'operation_date' => '30012025143000',
                    'currency_code' => '978',
                    'currency_amount' => '1500.000',
                    'currency_denominations' => '500*3',
                    'exchange_rate' => '3.667',
                    'dinar_counter_value' => '5500.500',
                    'operation_nature_code_av' => '1',
                    'operation_nature_code_bp' => '0510',
                    'client_identifier_type' => '1',
                    'client_identifier_code' => '12345678',
                    'client_last_name' => 'DUPONT',
                    'client_first_name' => 'JEAN',
                    'cashier_id' => 'CASH001'
                ]
            ]
        ];
        
        $response = $this->makeRequest('POST', '/api/bct/validate', $data);
        
        if ($response && isset($response['is_valid'])) {
            $this->addResult('BCT Validation', $response['is_valid'], 
                $response['is_valid'] ? 'Validation réussie' : 'Erreurs détectées');
        } else {
            $this->addResult('BCT Validation', false, 'Erreur validation');
        }
    }

    private function testMonthlyDeclarations(): void
    {
        echo "📊 Test Monthly Declarations...\n";
        $response = $this->makeRequest('GET', '/api/monthly-declarations/all-bureaux?month=1&year=2025', null, [
            'Authorization: Bearer ' . $this->jwtToken
        ]);
        
        if ($response && isset($response['success']) && $response['success']) {
            $this->addResult('Monthly Declarations', true, 'Déclarations récupérées');
        } else {
            $this->addResult('Monthly Declarations', false, 'Erreur déclarations');
        }
    }

    private function testOperations(): void
    {
        echo "📋 Test Create Operation...\n";
        $data = [
            'bureau_id' => 1,
            'declaration_period' => '202501',
            'operation' => [
                'operation_type' => 'A0',
                'operation_date' => '30012025143000',
                'currency_code' => '978',
                'currency_amount' => '1500.000',
                'currency_denominations' => '500*3',
                'exchange_rate' => '3.667',
                'dinar_counter_value' => '5500.500',
                'operation_nature_code_av' => '1',
                'operation_nature_code_bp' => '0510',
                'client_identifier_type' => '1',
                'client_identifier_code' => '12345678',
                'client_last_name' => 'DUPONT',
                'client_first_name' => 'JEAN',
                'cashier_id' => 'CASH001'
            ]
        ];
        
        $response = $this->makeRequest('POST', '/api/operations/create', $data, [
            'Authorization: Bearer ' . $this->jwtToken
        ]);
        
        if ($response && isset($response['success']) && $response['success']) {
            $this->addResult('Create Operation', true, 'Opération créée');
        } else {
            $this->addResult('Create Operation', false, 'Erreur création opération');
        }
    }

    private function testFileValidation(): void
    {
        echo "📁 Test File Validation Stats...\n";
        $response = $this->makeRequest('GET', '/api/file-validation/stats/1', null, [
            'Authorization: Bearer ' . $this->jwtToken
        ]);
        
        if ($response && isset($response['success']) && $response['success']) {
            $this->addResult('File Validation Stats', true, 'Statistiques récupérées');
        } else {
            $this->addResult('File Validation Stats', false, 'Erreur statistiques');
        }
    }

    private function makeRequest(string $method, string $endpoint, ?array $data = null, array $headers = []): ?array
    {
        $url = $this->baseUrl . $endpoint;
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => array_merge([
                'Content-Type: application/json',
                'Accept: application/json'
            ], $headers),
            CURLOPT_TIMEOUT => 30
        ]);

        if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return null;
        }

        $decoded = json_decode($response, true);
        return $decoded;
    }

    private function addResult(string $test, bool $success, string $message): void
    {
        $this->testResults[] = [
            'test' => $test,
            'success' => $success,
            'message' => $message
        ];
        
        $status = $success ? '✅' : '❌';
        echo "  {$status} {$test}: {$message}\n";
    }

    private function printSummary(): void
    {
        echo "\n📊 Résumé des Tests\n";
        echo str_repeat('=', 50) . "\n";
        
        $total = count($this->testResults);
        $passed = array_filter($this->testResults, fn($r) => $r['success']);
        $passedCount = count($passed);
        
        echo "Total: {$total} tests\n";
        echo "Réussis: {$passedCount}\n";
        echo "Échoués: " . ($total - $passedCount) . "\n";
        echo "Taux de réussite: " . round(($passedCount / $total) * 100, 2) . "%\n\n";
        
        if ($passedCount < $total) {
            echo "❌ Tests échoués:\n";
            foreach ($this->testResults as $result) {
                if (!$result['success']) {
                    echo "  - {$result['test']}: {$result['message']}\n";
                }
            }
        } else {
            echo "🎉 Tous les tests sont passés avec succès!\n";
        }
    }
}

// Exécution des tests
if (php_sapi_name() === 'cli') {
    $tester = new BridgeApiTester();
    $tester->runAllTests();
}
