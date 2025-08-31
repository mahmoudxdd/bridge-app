# 🚀 Bridge App - API Tests Documentation

## 📋 Vue d'ensemble

Cette documentation fournit tous les tests Postman pour l'API Backend de Bridge App, avec des exemples complets pour chaque endpoint.

## 🔧 Configuration

### Variables d'environnement Postman:
- `base_url`: `http://localhost:8000`
- `jwt_token`: (sera automatiquement défini après login)
- `bureau_id`: `1` (ID du bureau pour les tests)

---

## 🔐 Authentication APIs

### 1. Login
```http
POST {{base_url}}/api/auth/login
Content-Type: application/json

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

### 2. Get Current User
```http
GET {{base_url}}/api/auth/me
Authorization: Bearer {{jwt_token}}
```

### 3. Register Bureau (Admin only)
```http
POST {{base_url}}/api/auth/register/bureau
Authorization: Bearer {{jwt_token}}
Content-Type: application/json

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

### 4. Register User (Admin only)
```http
POST {{base_url}}/api/auth/register/user
Authorization: Bearer {{jwt_token}}
Content-Type: application/json

{
  "username": "testuser",
  "email": "testuser@example.com",
  "password": "password123",
  "firstName": "Test",
  "lastName": "User",
  "roles": ["ROLE_USER"],
  "bureauId": 1
}
```

### 5. List Bureaux (Admin only)
```http
GET {{base_url}}/api/auth/bureaux
Authorization: Bearer {{jwt_token}}
```

---

## 📊 Monthly Declarations APIs

### 1. Get Monthly Declarations
```http
GET {{base_url}}/api/monthly-declarations/{{bureau_id}}
Authorization: Bearer {{jwt_token}}
```

**Réponse attendue:**
```json
{
  "success": true,
  "data": [
    {
      "year": 2025,
      "month": 1,
      "month_name": "Janvier",
      "total_operations": 0,
      "total_achats": 0,
      "total_ventes": 0,
      "total_amount_achats": 0,
      "total_amount_ventes": 0,
      "status": "BROUILLON",
      "operations": []
    }
  ],
  "bureau": {
    "id": 1,
    "code": "BC001",
    "name": "Bureau Central"
  }
}
```

### 2. Get Monthly Declaration Details
```http
GET {{base_url}}/api/monthly-declarations/{{bureau_id}}/2025/1
Authorization: Bearer {{jwt_token}}
```

### 3. Test Monthly Declaration Details (Public - No Auth)
```http
GET {{base_url}}/api/monthly-declarations/test/{{bureau_id}}/2025/1
```

---

## 🔍 BCT Validation APIs

### 1. Health Check
```http
GET {{base_url}}/api/bct/health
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
    "GET /api/bct/health": "Vérifier la santé du service"
  }
}
```

### 2. Get Referentials
```http
GET {{base_url}}/api/bct/referentials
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
    }
  }
}
```

### 3. Validate Declaration
```http
POST {{base_url}}/api/bct/validate
Content-Type: application/json

{
  "header": {
    "office_id": "0001",
    "declaration_period": "012025",
    "counter_value_dinars": "5500.000",
    "number_of_entries": 1
  },
  "details": [
    {
      "record_type": "D",
      "office_id": "0001",
      "cashier_id": "CASH001",
      "operation_date": "15012025143000",
      "currency_amount": "1500.000",
      "currency_code": "978",
      "exchange_rate": "3.667",
      "dinar_counter_value": "5500.000",
      "operation_code": "A0",
      "operation_nature_code_av": "1",
      "operation_nature_code_bp": "0510",
      "client_identifier_type": "C",
      "client_identifier_code": "12345678",
      "client_last_name": "Dupont",
      "client_first_name": "Jean",
      "country_of_origin_code": "250",
      "client_nationality": "Française"
    }
  ]
}
```

**Réponse attendue (succès):**
```json
{
  "success": true,
  "message": "Validation réussie",
  "data": {
    "valid": true,
    "errors": [],
    "warnings": [],
    "summary": {
      "total_operations": 1,
      "valid_operations": 1,
      "invalid_operations": 0
    }
  }
}
```

### 4. Validate File Upload
```http
POST {{base_url}}/api/bct/validate-file
Content-Type: multipart/form-data

Form Data:
- declaration_file: [JSON file] (max 10MB)
```

---

## 📋 Operations APIs

### 1. Get Operations by Bureau
```http
GET {{base_url}}/api/operations/bureau/{{bureau_id}}
Authorization: Bearer {{jwt_token}}
```

### 2. Create Operation
```http
POST {{base_url}}/api/operations
Authorization: Bearer {{jwt_token}}
Content-Type: application/json

{
  "bureauId": 1,
  "type": "A0",
  "devise": "EUR",
  "montantDevise": 1000.00,
  "tauxChange": 3.667,
  "montantTND": 3667.00,
  "clientNom": "Dupont",
  "clientPrenom": "Jean",
  "clientCIN": "12345678",
  "clientNationalite": "Française",
  "caissierId": "CASH001",
  "numeroOperation": "OP-2025-001"
}
```

---

## 📁 File Validation APIs

### 1. Upload and Validate CSV File
```http
POST {{base_url}}/api/file-validation/upload
Authorization: Bearer {{jwt_token}}
Content-Type: multipart/form-data

Form Data:
- file: [CSV file with operations]
- bureauId: 1
```

**Format CSV attendu:**
```csv
Date,Type,Devise,MontantDevise,TauxChange,MontantTND,ClientNom,ClientPrenom,ClientCIN
15/01/2025,A0,EUR,1500.000,3.667,5500.500,Dupont,Jean,12345678
```

---

## 🧪 Instructions d'utilisation

1. **Importer la collection**: `Bridge_App_API_Tests.postman_collection.json`
2. **Configurer l'environnement**: Définir `base_url` = `http://localhost:8000`
3. **Démarrer le backend**: `symfony server:start`
4. **Tester l'authentification**: Commencer par le login pour obtenir le JWT token
5. **Exécuter les tests**: Suivre l'ordre des dossiers dans la collection

---

*✨ Documentation complète des APIs Bridge App - Prêt pour les tests Postman*
