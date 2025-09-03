# Architecture des Applications

Ce dossier contient la logique métier de l'application organisée selon les principes de l'architecture hexagonale et du Domain-Driven Design (DDD).

## Structure

Chaque application suit la même structure :

```
Applications/
├── AuthApp/
│   └── Services/
│       └── AuthenticationApplicationService.php
├── FileValidationApp/
│   └── Services/
│       ├── FileValidationApplicationService.php
│       └── BctFileValidationService.php
├── OperationApp/
│   └── Services/
│       └── OperationApplicationService.php
├── DeclarationValidationApp/
│   └── Services/
│       └── DeclarationValidationApplicationService.php
├── PublicBctApp/
│   └── Services/
│       └── PublicBctApplicationService.php
└── MonthlyDeclarationApp/
    └── Services/
        ├── MonthlyDeclarationApplicationService.php
        ├── MonthlyDeclarationService.php
        ├── DeclarationStatusService.php
        └── OperationFormattingService.php
```

## Principes

### 1. Séparation des responsabilités
- **Contrôleurs** : Gestion HTTP uniquement (validation des paramètres, appels aux services, formatage des réponses)
- **Services d'Application** : Orchestration de la logique métier, coordination entre les services
- **Services de Domaine** : Logique métier pure

### 2. Injection de dépendances
Tous les services d'application sont configurés dans `config/services_applications.yaml` et injectés automatiquement.

### 3. Gestion des erreurs
Les services d'application lancent des exceptions métier que les contrôleurs capturent et transforment en réponses HTTP appropriées.

## Applications

### AuthApp
Gestion de l'authentification et des autorisations.
- Authentification des utilisateurs
- Gestion des profils
- Vérification des permissions d'accès aux bureaux

### FileValidationApp
Validation des fichiers de déclaration.
- Upload et validation des fichiers
- Validation selon les règles BCT
- Gestion des erreurs et avertissements

### OperationApp
Gestion des opérations de change.
- Création d'opérations
- Validation des données métier
- Calcul automatique des dénominations

### DeclarationValidationApp
Validation des déclarations JSON.
- Validation de la structure des déclarations
- Validation des règles métier
- Génération de rapports de validation

### PublicBctApp
Services publics pour les données BCT.
- Récupération d'exemples de déclarations
- Statistiques publiques
- Référentiels

### MonthlyDeclarationApp
Gestion des déclarations mensuelles.
- Tableau de bord de la banque centrale
- Génération de PDF
- Statistiques et rapports

## Utilisation

### Dans un contrôleur

```php
class ExampleController extends AbstractController
{
    public function __construct(
        private readonly ExampleApplicationService $exampleService,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/example', methods: ['POST'])]
    public function example(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            $user = $this->getUser();
            
            // Déléguer à l'application service
            $result = $this->exampleService->processExample($data, $user);
            
            return $this->json($result);
            
        } catch (\Exception $e) {
            $this->logger->error('Erreur dans example', [
                'error' => $e->getMessage()
            ]);
            
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
```

### Dans un service d'application

```php
class ExampleApplicationService
{
    public function __construct(
        private readonly ExampleRepository $repository,
        private readonly LoggerInterface $logger
    ) {}

    public function processExample(array $data, User $user): array
    {
        // Validation des permissions
        if (!$this->canUserAccess($user)) {
            throw new \Exception('Accès non autorisé');
        }

        // Logique métier
        $result = $this->repository->process($data);

        // Logging
        $this->logger->info('Exemple traité', [
            'user_id' => $user->getId(),
            'result_count' => count($result)
        ]);

        return [
            'success' => true,
            'data' => $result
        ];
    }
}
```

## Migration

La migration de l'ancienne architecture vers cette nouvelle structure a été effectuée en :

1. Créant les services d'application pour chaque domaine métier
2. Extrayant la logique métier des contrôleurs vers ces services
3. Simplifiant les contrôleurs pour qu'ils ne contiennent que la gestion HTTP
4. Configurant l'injection de dépendances

## Tests

Pour tester les services d'application :

```php
class ExampleApplicationServiceTest extends TestCase
{
    private ExampleApplicationService $service;

    protected function setUp(): void
    {
        // Setup des mocks et du service
    }

    public function testProcessExample(): void
    {
        // Test de la logique métier
    }
}
```

## Bonnes pratiques

1. **Un service d'application par domaine métier**
2. **Pas de logique métier dans les contrôleurs**
3. **Gestion centralisée des erreurs**
4. **Logging approprié**
5. **Validation des permissions dans les services**
6. **Tests unitaires des services d'application**
