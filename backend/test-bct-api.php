<?php

/**
 * Script de test pour l'API de validation BCT
 */

// Configuration
$baseUrl = 'http://localhost:8000'; // Ajustez selon votre configuration
$endpoints = [
    'health' => '/api/bct/health',
    'validate' => '/api/bct/validate',
    'referentials' => '/api/bct/referentials'
];

echo "=== Test de l'API de Validation BCT ===\n\n";

// Test 1: Health Check
echo "1. Test Health Check...\n";
$response = makeRequest($baseUrl . $endpoints['health'], 'GET');
echo "Status: " . $response['status'] . "\n";
echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";

// Test 2: Référentiels
echo "2. Test Référentiels...\n";
$response = makeRequest($baseUrl . $endpoints['referentials'], 'GET');
echo "Status: " . $response['status'] . "\n";
echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";

// Test 3: Validation avec données valides
echo "3. Test Validation - Données Valides...\n";
echo "NOTE: Veuillez fournir des données réelles pour les tests de validation.\n";
echo "Aucune donnée d'exemple n'est fournie dans ce script.\n\n";

// Test 4: Validation avec erreurs
echo "4. Test Validation - Données Invalides...\n";
echo "NOTE: Veuillez fournir des données invalides réelles pour tester la validation d'erreurs.\n";
echo "Aucune donnée d'exemple n'est fournie dans ce script.\n\n";

// Test 5: JSON invalide
echo "5. Test JSON Invalide...\n";
$response = makeRequest($baseUrl . $endpoints['validate'], 'POST', null, '{"invalid": json}');
echo "Status: " . $response['status'] . "\n";
echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";

echo "=== Tests Terminés ===\n";

/**
 * Effectue une requête HTTP
 */
function makeRequest(string $url, string $method = 'GET', array $data = null, string $rawData = null): array
{
    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    if ($method === 'POST' && ($data || $rawData)) {
        $postData = $rawData ?: json_encode($data);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($error) {
        return [
            'status' => 'ERROR',
            'data' => ['error' => $error]
        ];
    }

    return [
        'status' => $httpCode,
        'data' => json_decode($response, true) ?: $response
    ];
}
