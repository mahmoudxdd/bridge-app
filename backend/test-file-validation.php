<?php

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use App\Kernel;

// Créer le kernel Symfony
$kernel = new Kernel('test', true);
$kernel->boot();
$container = $kernel->getContainer();

// Obtenir les services nécessaires
$fileValidationService = $container->get('App\Applications\FileValidationApp\Services\BctFileValidationService');
$entityManager = $container->get('doctrine.orm.entity_manager');
$bureauRepository = $entityManager->getRepository('App\Entity\Bureau');
$userRepository = $entityManager->getRepository('App\Entity\User');

echo "=== Test de l'API de Validation BCT ===\n\n";

try {
    // 1. Vérifier que les services sont disponibles
    echo "✓ Services chargés avec succès\n";

    // 2. Créer un fichier de test temporaire
    $testFilePath = __DIR__ . '/test-validation.json';
    if (!file_exists($testFilePath)) {
        echo "✗ Fichier de test non trouvé: $testFilePath\n";
        exit(1);
    }

    // 3. Créer une entité DeclarationFile pour le test
    $declarationFile = new \App\Entity\DeclarationFile();
    $declarationFile->setFilename('test-validation.json')
                   ->setFileType('JSON')
                   ->setFileSize(filesize($testFilePath))
                   ->setFilePath($testFilePath)
                   ->setDeclarationPeriod('012025');

    // 4. Tester la validation
    echo "Validation du fichier de test...\n";
    $validationResult = $fileValidationService->validateFile($declarationFile);

    echo "\n=== Résultats de la validation ===\n";
    echo "Fichier valide: " . ($validationResult->isValid() ? 'OUI' : 'NON') . "\n";
    echo "Nombre d'erreurs: " . $validationResult->getErrorCount() . "\n";
    echo "Nombre d'avertissements: " . $validationResult->getWarningCount() . "\n";

    if ($validationResult->hasErrors()) {
        echo "\n--- Erreurs détectées ---\n";
        foreach ($validationResult->getErrors() as $error) {
            echo "- [{$error->getCode()}] {$error->getMessage()}\n";
            if ($error->getContext()) {
                echo "  Contexte: {$error->getContext()}\n";
            }
            if ($error->getField()) {
                echo "  Champ: {$error->getField()}\n";
            }
        }
    }

    if ($validationResult->hasWarnings()) {
        echo "\n--- Avertissements ---\n";
        foreach ($validationResult->getWarnings() as $warning) {
            echo "- [{$warning->getCode()}] {$warning->getMessage()}\n";
        }
    }

    // 5. Afficher les données extraites
    $extractedData = $declarationFile->getExtractedData();
    if ($extractedData) {
        echo "\n--- Données extraites ---\n";
        echo "En-tête trouvé: " . (isset($extractedData['header']) ? 'OUI' : 'NON') . "\n";
        echo "Nombre d'opérations: " . (isset($extractedData['details']) ? count($extractedData['details']) : 0) . "\n";
        
        if (isset($extractedData['header'])) {
            $header = $extractedData['header'];
            echo "Bureau: " . ($header['bureau_identifier'] ?? 'N/A') . "\n";
            echo "Période: " . ($header['declaration_period'] ?? 'N/A') . "\n";
            echo "Nombre d'entrées déclaré: " . ($header['number_of_entries'] ?? 'N/A') . "\n";
        }
    }

    echo "\n=== Test des parsers ===\n";

    // Test du parser JSON
    $jsonParser = $container->get('App\Applications\FileValidationApp\Parsers\JsonParser');
    echo "Test du parser JSON...\n";
    $jsonData = $jsonParser->parse($testFilePath);
    echo "Parser JSON: " . ($jsonData ? 'OK' : 'ERREUR') . "\n";

    if ($jsonData) {
        echo "Structure détectée: header=" . (isset($jsonData['header']) ? 'OUI' : 'NON') . 
             ", details=" . (isset($jsonData['details']) ? count($jsonData['details']) : 0) . "\n";
    }

    echo "\n=== Test des règles BCT ===\n";

    // Test du service référentiel BCT
    $referentialService = $container->get('App\Applications\BctValidationApp\Services\BctReferentialService');
    
    // Test des bureaux
    echo "Test bureau '0001': " . ($referentialService->isValidOfficeId('0001') ? 'VALIDE' : 'INVALIDE') . "\n";
    echo "Test bureau '9999': " . ($referentialService->isValidOfficeId('9999') ? 'VALIDE' : 'INVALIDE') . "\n";
    
    // Test des devises
    echo "Test devise EUR (978): " . ($referentialService->isValidCurrencyCode('978') ? 'VALIDE' : 'INVALIDE') . "\n";
    echo "Test devise USD (840): " . ($referentialService->isValidCurrencyCode('840') ? 'VALIDE' : 'INVALIDE') . "\n";
    echo "Test devise invalide (999): " . ($referentialService->isValidCurrencyCode('999') ? 'VALIDE' : 'INVALIDE') . "\n";

    echo "\n✓ Test de l'API de validation BCT terminé avec succès !\n";

} catch (\Exception $e) {
    echo "\n✗ Erreur lors du test: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
