# 🧪 Exemples de Tests API - Bridge App

## 📋 Cas de Test par Endpoint

### 🔐 Authentication Tests

#### Test 1: Login Réussi
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "admin123"
  }'
```

#### Test 2: Login Échoué
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "wrong_password"
  }'
```

**Réponse d'erreur attendue:**
```json
{
  "success": false,
  "message": "Identifiants invalides.",
  "errors": {
    "credentials": "Nom d'utilisateur ou mot de passe incorrect."
  }
}
```

---

### 📊 Monthly Declarations Tests

#### Test 3: Récupérer Déclarations avec Filtres
```bash
curl -X GET "http://localhost:8000/api/monthly-declarations/all-bureaux?month=1&year=2025" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

#### Test 4: Déclaration Bureau Inexistant
```bash
curl -X GET http://localhost:8000/api/monthly-declarations/999 \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**Réponse d'erreur attendue:**
```json
{
  "success": false,
  "message": "Bureau non trouvé"
}
```

---

### 🔍 BCT Validation Tests

#### Test 5: Validation JSON Valide
```bash
curl -X POST http://localhost:8000/api/bct/validate \
  -H "Content-Type: application/json" \
  -d '{
    "bureau_id": "BC001",
    "declaration_period": "202501",
    "operations": [
      {
        "operation_type": "A0",
        "operation_date": "30012025143000",
        "currency_code": "978",
        "currency_amount": "1500.000",
        "currency_denominations": "500*3",
        "exchange_rate": "3.667",
        "dinar_counter_value": "5500.500",
        "operation_nature_code_av": "1",
        "operation_nature_code_bp": "0510",
        "client_identifier_type": "1",
        "client_identifier_code": "12345678",
        "client_last_name": "DUPONT",
        "client_first_name": "JEAN",
        "cashier_id": "CASH001"
      }
    ]
  }'
```

#### Test 6: Validation JSON Invalide
```bash
curl -X POST http://localhost:8000/api/bct/validate \
  -H "Content-Type: application/json" \
  -d '{
    "bureau_id": "BC001",
    "operations": [
      {
        "operation_type": "INVALID_TYPE",
        "currency_code": "999"
      }
    ]
  }'
```

**Réponse d'erreur attendue:**
```json
{
  "is_valid": false,
  "errors": [
    {
      "field": "operations[0].operation_type",
      "message": "Type d'opération invalide. Valeurs autorisées: A0, A1, A2, V0, V1, V2, V3"
    },
    {
      "field": "operations[0].currency_code",
      "message": "Code devise invalide"
    },
    {
      "field": "declaration_period",
      "message": "Période de déclaration manquante"
    }
  ],
  "warnings": []
}
```

---

### 📁 File Validation Tests

#### Test 7: Upload Fichier CSV
```bash
curl -X POST http://localhost:8000/api/file-validation/upload \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -F "file=@declaration_test.csv" \
  -F "bureau_id=1" \
  -F "declaration_period=202501"
```

#### Test 8: Upload Fichier Trop Volumineux
```bash
curl -X POST http://localhost:8000/api/file-validation/upload \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -F "file=@large_file.csv" \
  -F "bureau_id=1"
```

**Réponse d'erreur attendue:**
```json
{
  "success": false,
  "message": "Fichier trop volumineux (max 50MB)"
}
```

---

### 📋 Operations Tests

#### Test 9: Créer Opération Complète
```bash
curl -X POST http://localhost:8000/api/operations/create \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "bureau_id": 1,
    "declaration_period": "202501",
    "operation": {
      "operation_type": "V0",
      "operation_date": "30012025150000",
      "currency_code": "840",
      "currency_amount": "2000.000",
      "currency_denominations": "500*4",
      "exchange_rate": "3.200",
      "dinar_counter_value": "6400.000",
      "operation_nature_code_av": "8",
      "operation_nature_code_bp": "0510",
      "client_identifier_type": "1",
      "client_identifier_code": "87654321",
      "client_last_name": "MARTIN",
      "client_first_name": "PIERRE",
      "cashier_id": "CASH002"
    }
  }'
```

#### Test 10: Opération avec Données Manquantes
```bash
curl -X POST http://localhost:8000/api/operations/create \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "bureau_id": 1,
    "operation": {
      "operation_type": "A0"
    }
  }'
```

**Réponse d'erreur attendue:**
```json
{
  "success": false,
  "message": "Champ requis manquant: declaration_period"
}
```

---

## 🎯 Scénarios de Test Complets

### Scénario 1: Workflow Complet Bureau
1. Login admin → Récupérer token
2. Créer bureau → Obtenir bureau_id
3. Créer utilisateur bureau → Associer au bureau
4. Login utilisateur bureau → Nouveau token
5. Créer opération → Vérifier création
6. Upload fichier → Valider traitement
7. Consulter déclarations → Vérifier données

### Scénario 2: Validation BCT Complète
1. Health check → Vérifier service
2. Récupérer référentiels → Obtenir codes valides
3. Valider JSON simple → Test basique
4. Valider JSON complexe → Test avancé
5. Upload fichier JSON → Test fichier
6. Vérifier erreurs → Test validation

---

## 📊 Codes de Statut et Messages

### Succès (2xx)
- `200`: Opération réussie
- `201`: Ressource créée

### Erreurs Client (4xx)
- `400`: Données invalides
- `401`: Token manquant/invalide
- `403`: Permissions insuffisantes
- `404`: Ressource non trouvée

### Erreurs Serveur (5xx)
- `500`: Erreur interne

---

## 🔧 Outils de Test

### Postman
1. Importer `Bridge_App_Complete_API_Collection.postman_collection.json`
2. Importer `Bridge_App_Environment.postman_environment.json`
3. Exécuter les tests dans l'ordre

### cURL
Utiliser les exemples cURL fournis ci-dessus

### Scripts de Test
Voir `backend/test-bct-api.php` pour des tests automatisés

---

*✨ Exemples complets pour tester toutes les APIs Bridge App*
