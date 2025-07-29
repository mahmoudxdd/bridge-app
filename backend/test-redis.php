<?php

require_once 'vendor/autoload.php';

use Predis\Client;

echo "🔍 Test de la connexion Redis...\n";

try {
    // Test avec Predis
    $redis = new Client([
        'scheme' => 'tcp',
        'host'   => '127.0.0.1',
        'port'   => 6379,
    ]);
    
    // Test de ping
    $response = $redis->ping();
    echo "✅ Ping Redis: " . $response . "\n";
    
    // Test d'écriture/lecture
    $redis->set('test_key', 'Hello Redis from Symfony!');
    $value = $redis->get('test_key');
    echo "✅ Test écriture/lecture: " . $value . "\n";
    
    // Test avec TTL
    $redis->setex('test_ttl', 10, 'This will expire in 10 seconds');
    $ttl = $redis->ttl('test_ttl');
    echo "✅ Test TTL: " . $ttl . " secondes restantes\n";
    
    // Nettoyage
    $redis->del(['test_key', 'test_ttl']);
    echo "✅ Nettoyage effectué\n";
    
    echo "\n🎉 Redis fonctionne parfaitement avec votre projet !\n";
    
} catch (Exception $e) {
    echo "❌ Erreur Redis: " . $e->getMessage() . "\n";
    echo "💡 Assurez-vous que Redis est démarré: redis-server\n";
}
