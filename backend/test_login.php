<?php

// Test simple pour vérifier l'endpoint de login
$url = 'http://127.0.0.1:8000/api/auth/login';
$data = [
    'username' => 'admin',
    'password' => 'admin123'
];

$options = [
    'http' => [
        'header' => "Content-type: application/json\r\n",
        'method' => 'POST',
        'content' => json_encode($data)
    ]
];

$context = stream_context_create($options);
$result = file_get_contents($url, false, $context);

if ($result === FALSE) {
    echo "Erreur lors de la requête\n";
    print_r($http_response_header);
} else {
    echo "Réponse du serveur:\n";
    echo $result . "\n";
    
    // Afficher les headers de réponse
    echo "\nHeaders de réponse:\n";
    print_r($http_response_header);
}
