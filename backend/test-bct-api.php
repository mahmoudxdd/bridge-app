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
$validData = [
    "header" => [
        "office_id" => "1234",
        "declaration_period" => "072025",
        "counter_value_dinars" => "4650.000",
        "number_of_entries" => 1,
        "operation_type" => "Purchase"
    ],
    "details" => [
        [
            "record_type" => "D",
            "office_id" => "1234",
            "cashier_id" => "caissier001",
            "operation_date" => "30072025103045",
            "currency_amount" => "1500.000",
            "currency_code" => "840",
            "exchange_rate" => "3.10000000",
            "counter_value_dinars" => "4650.000",
            "operation_code" => "A0",
            "nature_code" => 1,
            "balance_of_payments_code" => "0510",
            "client_id_type" => "E",
            "client_id_code" => "P1234567",
            "client_last_name" => "Smith",
            "client_first_name" => "John",
            "client_country_code" => "840",
            "client_nationality" => "USA"
        ]
    ]
];

$response = makeRequest($baseUrl . $endpoints['validate'], 'POST', $validData);
echo "Status: " . $response['status'] . "\n";
echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";

// Test 4: Validation avec erreurs
echo "4. Test Validation - Données Invalides...\n";
$invalidData = [
    "header" => [
        "office_id" => "9999", // Bureau inexistant
        "declaration_period" => "132025", // Mois invalide
        "counter_value_dinars" => "-100.000", // Montant négatif
        "number_of_entries" => 2 // Ne correspond pas au nombre réel
    ],
    "details" => [
        [
            "record_type" => "X", // Type invalide
            "office_id" => "1234", // Ne correspond pas à l'en-tête
            "cashier_id" => "", // Manquant
            "operation_date" => "32072025103045", // Date invalide
            "currency_amount" => "abc", // Format invalide
            "currency_code" => "999", // Code devise invalide
            "operation_code" => "XX", // Code opération invalide
            "client_nationality" => "ISR" // Nationalité interdite
        ]
    ]
];

$response = makeRequest($baseUrl . $endpoints['validate'], 'POST', $invalidData);
echo "Status: " . $response['status'] . "\n";
echo "Response: " . json_encode($response['data'], JSON_PRETTY_PRINT) . "\n\n";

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
