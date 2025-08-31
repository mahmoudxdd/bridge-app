# 🚀 Bridge App - Documentation Complète des APIs Backend

## 📋 Vue d'ensemble

Cette documentation présente toutes les APIs disponibles dans le backend Bridge App avec des exemples Postman complets, les JSON de test et les réponses attendues.

**Base URL:** `http://localhost:8000`

---

## 🔐 1. Authentication APIs (`/api/auth`)

### 1.1 Login
```http
POST /api/auth/login
Content-Type: application/json
```

**JSON de test:**
```json
{
  "username": "admin",
  "password": "admin123"
}
```

**Réponse attendue:**
```json
{
  "success": true,
  "data": {
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "user": {
      "id": 1,
      "username": "admin",
      "email": "admin@bridge.tn",
      "roles": ["ROLE_CENTRAL_BANK_ADMIN"],
      "bureau": null
    }
  },
  "message": "Connexion réussie"
}
```

### 1.2 Get Current User Info
```http
GET /api/auth/me
Authorization: Bearer {{jwt_token}}
```

**Réponse attendue:**
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "username": "admin",
      "email": "admin@bridge.tn",
      "firstName": "Admin",
      "lastName": "System",
      "fullName": "Admin System",
      "roles": ["ROLE_CENTRAL_BANK_ADMIN"],
      "bureau": null,
      "lastLoginAt": "2025-01-30 14:30:00"
    }
  }
}
```

### 1.3 Register Bureau (Admin only)
```http
POST /api/auth/register/bureau
Authorization: Bearer {{jwt_token}}
Content-Type: application/json
```

**JSON de test:**
```json
{
  "name": "Bureau Test Postman",
  "code": "BTP001",
  "address": "123 Rue Test",
  "city": "Tunis",
  "phone": "+216 71 123 456",
  "email": "test@bureau.tn",
  "licenseNumber": "LIC-TEST-001"
}
```

**Réponse attendue:**
```json
{
  "success": true,
  "message": "Bureau créé avec succès.",
  "data": {
    "bureau": {
      "id": 2,
      "code": "BTP001",
      "name": "Bureau Test Postman",
      "licenseNumber": "LIC-TEST-001",
      "address": "123 Rue Test",
      "city": "Tunis",
      "phone": "+216 71 123 456",
      "email": "test@bureau.tn",
      "isActive": true
    }
  }
}
```

### 1.4 Register User (Admin only)
```http
POST /api/auth/register/user
Authorization: Bearer {{jwt_token}}
Content-Type: application/json
```

**JSON de test:**
```json
{
  "username": "user_test",
  "email": "user@test.tn",
  "password": "password123",
  "firstName": "Test",
  "lastName": "User",
  "bureau_id": 1,
  "roles": ["ROLE_BUREAU_ADMIN"]
}
```

### 1.5 List Bureaux (Admin only)
```http
GET /api/auth/bureaux
Authorization: Bearer {{jwt_token}}
```

**Réponse attendue:**
```json
{
  "success": true,
  "data": {
    "bureaux": [
      {
        "id": 1,
        "code": "BC001",
        "name": "Bureau Central",
        "licenseNumber": "LIC-001",
        "address": "Avenue Habib Bourguiba",
        "city": "Tunis",
        "phone": "+216 71 123 456",
        "email": "central@bureau.tn",
        "isActive": true,
        "createdAt": "2025-01-30 10:00:00"
      }
    ],
    "total": 1
  }
}
```

---

## 📊 2. Monthly Declarations APIs (`/api/monthly-declarations`)

### 2.1 Get All Bureaux Declarations
```http
GET /api/monthly-declarations/all-bureaux?month=1&year=2025
Authorization: Bearer {{jwt_token}}
```

**Réponse attendue:**
```json
{
  "success": true,
  "data": [
    {
      "bureau": {
        "id": 1,
        "code": "BC001",
        "name": "Bureau Central",
        "license_number": "LIC-001",
        "city": "Tunis",
        "address": "Avenue Habib Bourguiba",
        "is_active": true
      },
      "declarations": [
        {
          "year": 2025,
          "month": 1,
          "month_name": "Janvier",
          "total_operations": 5,
          "total_achats": 3,
          "total_ventes": 2,
          "total_amount_achats": 15000.00,
          "total_amount_ventes": 8000.00,
          "status": "BROUILLON"
        }
      ]
    }
  ],
  "filters": {
    "month": "1",
    "year": "2025"
  }
}
```

### 2.2 Get Monthly Declarations for Bureau
```http
GET /api/monthly-declarations/{bureauId}
Authorization: Bearer {{jwt_token}}
```

### 2.3 Get Monthly Declaration Details
```http
GET /api/monthly-declarations/{bureauId}/2025/1
Authorization: Bearer {{jwt_token}}
```

### 2.4 Test Monthly Declaration Details (Public)
```http
GET /api/monthly-declarations/test/{bureauId}/2025/1
```

### 2.5 Get All Operations with Filters
```http
GET /api/monthly-declarations/operations/all?month=1&year=2025&bureau_id=1&limit=50&offset=0
Authorization: Bearer {{jwt_token}}
```

---

## 🔍 3. BCT Validation APIs (`/api/bct`)

### 3.1 Health Check
```http
GET /api/bct/health
```

**Réponse attendue:**
```json
{
  "status": "healthy",
  "service": "BCT Validation API",
  "version": "1.0.0",
  "timestamp": "2025-01-30 14:30:00",
  "endpoints": {
    "POST /api/bct/validate": "Valider une déclaration JSON",
    "POST /api/bct/validate-file": "Valider un fichier JSON",
    "GET /api/bct/referentials": "Obtenir les référentiels",
    "POST /api/bct/generate-example-pdf": "Générer un PDF exemple",
    "GET /api/bct/health": "Vérifier la santé du service"
  }
}
```

### 3.2 Get Referentials
```http
GET /api/bct/referentials
```

**Réponse attendue:**
```json
{
  "success": true,
  "data": {
    "currency_codes": {
      "840": "USD",
      "978": "EUR",
      "826": "GBP",
      "756": "CHF",
      "392": "JPY"
    },
    "country_codes": {
      "840": "USA",
      "250": "FRA",
      "276": "DEU",
      "826": "GBR",
      "788": "TUN"
    },
    "operation_codes": {
      "A0": "Achat auprès d'un client",
      "A1": "Achat auprès d'un intermédiaire agréé",
      "A2": "Achat auprès d'une banque",
      "V0": "Vente à un client",
      "V1": "Vente à un intermédiaire agréé",
      "V2": "Vente à une banque",
      "V3": "Vente à la BCT"
    },
    "nature_codes": {
      "purchase": [1, 2, 3, 4, 5, 6, 7],
      "sale": [8, 9, 10, 11]
    }
  }
}
```

### 3.3 Validate Declaration JSON
```http
POST /api/bct/validate
Content-Type: application/json
```

**JSON de test:**
```json
{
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
}
```

### 3.4 Validate File Upload
```http
POST /api/bct/validate-file
Content-Type: multipart/form-data
```

**Form Data:**
- `declaration_file`: [Fichier JSON] (max 10MB)

---

## 📋 4. Operations APIs (`/api/operations`)

### 4.1 Create Operation
```http
POST /api/operations/create
Authorization: Bearer {{jwt_token}}
Content-Type: application/json
```

**JSON de test:**
```json
{
  "bureau_id": 1,
  "declaration_period": "202501",
  "operation": {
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
}
```

**Réponse attendue:**
```json
{
  "success": true,
  "message": "Opération créée avec succès",
  "operation_id": 123
}
```

---

## 📄 5. Declaration Validation APIs (`/api/declaration`)

### 5.1 Validate Declaration JSON
```http
POST /api/declaration/validate
Content-Type: application/json
```

**JSON de test:**
```json
{
  "bureau_id": "BC001",
  "declaration_period": "202501",
  "operations": [
    {
      "operation_type": "A0",
      "operation_date": "30012025143000",
      "currency_code": "978",
      "currency_amount": "1500.000",
      "exchange_rate": "3.667",
      "dinar_counter_value": "5500.500",
      "client_identifier_code": "12345678",
      "client_last_name": "DUPONT"
    }
  ]
}
```

**Réponse attendue (succès):**
```json
{
  "is_valid": true,
  "errors": [],
  "warnings": [],
  "summary": {
    "total_operations": 1,
    "total_amount": 1500.000,
    "validation_date": "2025-01-30 14:30:00"
  }
}
```

**Réponse attendue (erreur):**
```json
{
  "is_valid": false,
  "errors": [
    {
      "field": "operations[0].currency_code",
      "message": "Code devise invalide"
    }
  ]
}
```

### 5.2 Validate Declaration File
```http
POST /api/declaration/validate-file
Content-Type: multipart/form-data
```

**Form Data:**
- `declaration_file`: [Fichier JSON]

---

## 📁 6. File Validation APIs (`/api/file-validation`)

### 6.1 Upload and Validate File
```http
POST /api/file-validation/upload
Authorization: Bearer {{jwt_token}}
Content-Type: multipart/form-data
```

**Form Data:**
- `file`: [Fichier CSV/JSON/PDF]
- `bureau_id`: 1
- `declaration_period`: "202501" (optionnel)

**Réponse attendue:**
```json
{
  "success": true,
  "message": "Fichier traité avec succès",
  "data": {
    "file_id": 15,
    "filename": "declaration_janvier_2025.csv",
    "validation_status": "VALID",
    "is_valid": true,
    "errors_count": 0,
    "warnings_count": 2,
    "operations_count": 25,
    "total_amount": 45000.00,
    "uploaded_at": "2025-01-30 14:30:00",
    "validation_details": {
      "errors": [],
      "warnings": [
        {
          "field": "operation_5.exchange_rate",
          "message": "Taux de change inhabituel"
        }
      ]
    }
  }
}
```

### 6.2 Get Files List for Bureau
```http
GET /api/file-validation/files/{bureauId}?status=VALID&period=202501&limit=50
Authorization: Bearer {{jwt_token}}
```

**Réponse attendue:**
```json
{
  "success": true,
  "data": [
    {
      "id": 15,
      "filename": "declaration_janvier_2025.csv",
      "file_type": "CSV",
      "file_size": 2048,
      "validation_status": "VALID",
      "declaration_period": "202501",
      "operations_count": 25,
      "total_amount": 45000.00,
      "uploaded_at": "2025-01-30 14:30:00",
      "validated_at": "2025-01-30 14:31:00",
      "uploaded_by": "admin",
      "has_errors": false,
      "has_warnings": true,
      "errors_count": 0,
      "warnings_count": 2
    }
  ],
  "total": 1
}
```

### 6.3 Get File Details
```http
GET /api/file-validation/file/{id}
Authorization: Bearer {{jwt_token}}
```

### 6.4 Get Validation Details
```http
GET /api/file-validation/files/{fileId}/validation-details
Authorization: Bearer {{jwt_token}}
```

### 6.5 Get File Statistics
```http
GET /api/file-validation/stats/{bureauId}
Authorization: Bearer {{jwt_token}}
```

**Réponse attendue:**
```json
{
  "success": true,
  "data": {
    "status_counts": {
      "VALID": 15,
      "INVALID": 3,
      "PENDING": 2
    },
    "file_type_stats": {
      "CSV": 12,
      "JSON": 6,
      "PDF": 2
    },
    "recent_errors": [
      {
        "id": 18,
        "filename": "declaration_error.csv",
        "validation_status": "INVALID",
        "uploaded_at": "2025-01-30 13:00:00",
        "errors_count": 5
      }
    ],
    "total_files": 20
  }
}
```

---

## 📋 7. Exemples de Fichiers pour Tests

### 7.1 Fichier CSV pour Upload
```csv
Date,Type,Devise,MontantDevise,TauxChange,MontantTND,ClientNom,ClientPrenom,ClientCIN
30/01/2025,A0,EUR,1500.000,3.667,5500.500,DUPONT,JEAN,12345678
30/01/2025,V0,USD,2000.000,3.200,6400.000,MARTIN,PIERRE,87654321
```

### 7.2 Fichier JSON pour Validation BCT
```json
{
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
    },
    {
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
  ]
}
```

---

## 🎯 8. Configuration Postman

### Variables d'environnement:
```json
{
  "base_url": "http://localhost:8000",
  "jwt_token": "",
  "bureau_id": "1"
}
```

### Headers globaux:
```
Content-Type: application/json
Authorization: Bearer {{jwt_token}}
```

### Script de pré-requête pour l'authentification:
```javascript
// Dans les tests qui nécessitent l'authentification
if (!pm.environment.get("jwt_token")) {
    pm.sendRequest({
        url: pm.environment.get("base_url") + "/api/auth/login",
        method: 'POST',
        header: {
            'Content-Type': 'application/json',
        },
        body: {
            mode: 'raw',
            raw: JSON.stringify({
                "username": "admin",
                "password": "admin123"
            })
        }
    }, function (err, response) {
        if (response.json().success) {
            pm.environment.set("jwt_token", response.json().data.token);
        }
    });
}
```

---

## 🔧 9. Codes d'erreur communs

| Code | Description |
|------|-------------|
| 200 | Succès |
| 400 | Données invalides |
| 401 | Non authentifié |
| 403 | Accès refusé |
| 404 | Ressource non trouvée |
| 500 | Erreur serveur |

---

## 🧪 10. Séquence de Tests Recommandée

### Étape 1: Tests de base
1. `GET /api/bct/health` - Vérifier que le service fonctionne
2. `GET /api/bct/referentials` - Récupérer les référentiels

### Étape 2: Authentification
3. `POST /api/auth/login` - Se connecter et récupérer le token
4. `GET /api/auth/me` - Vérifier les informations utilisateur

### Étape 3: Gestion des bureaux (Admin seulement)
5. `GET /api/auth/bureaux` - Lister les bureaux
6. `POST /api/auth/register/bureau` - Créer un nouveau bureau
7. `POST /api/auth/register/user` - Créer un utilisateur

### Étape 4: Opérations et déclarations
8. `POST /api/operations/create` - Créer une opération
9. `GET /api/monthly-declarations/{bureauId}` - Voir les déclarations
10. `GET /api/monthly-declarations/{bureauId}/2025/1` - Détails d'une déclaration

### Étape 5: Validation de fichiers
11. `POST /api/file-validation/upload` - Upload et validation
12. `GET /api/file-validation/files/{bureauId}` - Liste des fichiers
13. `GET /api/file-validation/stats/{bureauId}` - Statistiques

### Étape 6: Validation BCT
14. `POST /api/bct/validate` - Validation JSON directe
15. `POST /api/declaration/validate` - Validation de déclaration

---

## 📝 11. Notes importantes

1. **Authentification**: Tous les endpoints (sauf `/health`, `/referentials` et les endpoints de test) nécessitent un token JWT
2. **Permissions**: Les admins centraux ont accès à tous les bureaux, les admins de bureau seulement au leur
3. **Formats de date**: Utiliser le format BCT `ddmmyyyyhhmmss` pour les dates d'opération
4. **Taille des fichiers**: Maximum 50MB pour les uploads
5. **Types de fichiers supportés**: PDF, CSV, JSON, TXT

---

*✨ Documentation complète - Prêt pour les tests Postman*
