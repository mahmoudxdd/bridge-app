# 📋 API de Validation BCT - Documentation

## 🎯 **Vue d'Ensemble**

L'API de validation BCT permet de valider les déclarations d'opérations de change selon les spécifications de la Banque Centrale de Tunisie.

### **🏗️ Architecture**
- **Framework** : Symfony 6+
- **Architecture** : Triple couche personnalisée
- **Logique métier** : Dans `src/Applications/BctValidationApp/`
- **Validation** : Multi-niveaux (structure, métier, référentiels)

---

## 🚀 **Endpoints Disponibles**

### **1. Health Check**
```http
GET /api/bct/health
```

**Réponse :**
```json
{
  "status": "healthy",
  "service": "BCT Validation API",
  "version": "1.0.0",
  "timestamp": "2025-07-30 14:30:00",
  "endpoints": {
    "POST /api/bct/validate": "Valider une déclaration JSON",
    "POST /api/bct/validate-file": "Valider un fichier JSON",
    "GET /api/bct/referentials": "Obtenir les référentiels",
    "GET /api/bct/health": "Vérifier la santé du service"
  }
}
```

### **2. Validation de Déclaration**
```http
POST /api/bct/validate
Content-Type: application/json
```

**Corps de la requête :**
```json
{
  "header": {
    "office_id": "1234",
    "declaration_period": "072025",
    "counter_value_dinars": "4650.000",
    "number_of_entries": 1,
    "operation_type": "Purchase"
  },
  "details": [
    {
      "record_type": "D",
      "office_id": "1234",
      "cashier_id": "caissier001",
      "operation_date": "30072025103045",
      "currency_amount": "1500.000",
      "currency_code": "840",
      "exchange_rate": "3.10000000",
      "counter_value_dinars": "4650.000",
      "operation_code": "A0",
      "nature_code": 1,
      "balance_of_payments_code": "0510"
    }
  ]
}
```

**Réponse (Succès) :**
```json
{
  "is_valid": true,
  "errors": [],
  "warnings": [],
  "summary": {
    "total_operations": 1,
    "header_office_id": "1234",
    "declaration_period": "072025",
    "total_errors": 0,
    "validation_timestamp": "2025-07-30 14:30:00",
    "is_complete": true
  },
  "timestamp": "2025-07-30 14:30:00",
  "error_count": 0,
  "warning_count": 0
}
```

**Réponse (Erreurs) :**
```json
{
  "is_valid": false,
  "errors": [
    {
      "field": "header.office_id",
      "message": "Identifiant du bureau de change non trouvé dans la base BCT",
      "code": "INVALID_OFFICE_ID"
    },
    {
      "field": "details[0].client_nationality",
      "message": "Nationalité israélienne non autorisée",
      "code": "FORBIDDEN_NATIONALITY"
    }
  ],
  "warnings": [],
  "summary": {
    "total_operations": 1,
    "total_errors": 2,
    "validation_timestamp": "2025-07-30 14:30:00"
  }
}
```

### **3. Validation de Fichier**
```http
POST /api/bct/validate-file
Content-Type: multipart/form-data
```

**Paramètres :**
- `declaration_file` : Fichier JSON (max 10MB)

### **4. Référentiels BCT**
```http
GET /api/bct/referentials
```

**Réponse :**
```json
{
  "success": true,
  "data": {
    "currency_codes": {
      "840": "USD",
      "978": "EUR",
      "826": "GBP"
    },
    "country_codes": {
      "840": "USA",
      "250": "FRA",
      "788": "TUN"
    },
    "operation_codes": {
      "A0": "Achat auprès d'un client",
      "V0": "Vente à un client"
    }
  }
}
```

---

## 📋 **Règles de Validation**

### **🏢 En-tête (Header)**

| Champ | Type | Obligatoire | Règles |
|-------|------|-------------|--------|
| `office_id` | string | ✅ | 4 chiffres, doit exister dans la base BCT |
| `declaration_period` | string | ✅ | Format MMAAAA (ex: 072025) |
| `counter_value_dinars` | string | ✅ | Format numérique (14.3) |
| `number_of_entries` | integer | ✅ | Doit correspondre au nombre d'opérations |
| `operation_type` | string | ❌ | Purchase, Sale, Mixed |

### **📊 Détails (Details)**

#### **Champs Communs :**
| Champ | Type | Obligatoire | Règles |
|-------|------|-------------|--------|
| `record_type` | string | ✅ | Doit être "D" |
| `office_id` | string | ✅ | Doit correspondre à l'en-tête |
| `cashier_id` | string | ✅ | Max 20 caractères alphanumériques |
| `operation_date` | string | ✅ | Format JJMMAAAAhhmmss |
| `currency_amount` | string | ✅ | Format numérique (14.3) |
| `currency_code` | string | ✅ | Code ISO numérique 3 chiffres |
| `operation_code` | string | ✅ | A0, A1, A2, V0, V1, V2, V3 |

#### **Opération A0 (Achat Client) :**
| Champ | Obligatoire | Règles |
|-------|-------------|--------|
| `exchange_rate` | ✅ | Format (3.8) |
| `nature_code` | ✅ | 1-7 |
| `balance_of_payments_code` | ✅ | Doit exister dans référentiel BCT |

**Règles Conditionnelles A0 :**
- Si `nature_code = 7` : `bct_authorization_number` et `bct_authorization_date` obligatoires
- Si `nature_code = 6` : `mission_order_number` et `mission_order_date` obligatoires
- Si `counter_value_dinars > 5000` : Identité client obligatoire
- Si `counter_value_dinars ≥ 20000` : Déclaration douane obligatoire

#### **Opération V0 (Vente Client) :**
| Champ | Obligatoire | Règles |
|-------|-------------|--------|
| `purchase_sale_nature_code` | ✅ | 8-11 |

**Règles Conditionnelles V0 :**
- Si `nature_code = 11` : Autorisation BCT obligatoire
- Si `nature_code = 8` : Bordereau d'achat initial obligatoire

---

## 🔍 **Codes d'Erreur**

### **Erreurs Structurelles :**
- `MISSING_HEADER` : En-tête manquant
- `INVALID_DETAILS` : Section détails invalide
- `INVALID_JSON` : JSON malformé

### **Erreurs En-tête :**
- `MISSING_OFFICE_ID` : ID bureau manquant
- `INVALID_OFFICE_ID_FORMAT` : Format ID bureau invalide
- `INVALID_PERIOD_FORMAT` : Format période invalide
- `INVALID_MONTH` : Mois invalide (1-12)
- `INVALID_YEAR` : Année invalide

### **Erreurs Détails :**
- `INVALID_RECORD_TYPE` : Type d'enregistrement invalide
- `OFFICE_ID_MISMATCH` : ID bureau ne correspond pas
- `MISSING_CASHIER_ID` : ID caissier manquant
- `INVALID_DATE_FORMAT` : Format date invalide
- `INVALID_CURRENCY_CODE` : Code devise invalide
- `FORBIDDEN_NATIONALITY` : Nationalité interdite (ISR)

### **Erreurs Croisées :**
- `ENTRY_COUNT_MISMATCH` : Nombre d'écritures incorrect
- `AMOUNT_TOTAL_MISMATCH` : Total montants incorrect
- `DATE_OUTSIDE_PERIOD` : Date hors période déclarée

---

## 🧪 **Tests**

### **Lancer les Tests :**
```bash
# Test via script PHP
php test-bct-api.php

# Test avec curl
curl -X POST http://localhost:8000/api/bct/validate \
  -H "Content-Type: application/json" \
  -d @test-bct-validation.json
```

### **Exemples de Test :**

#### **Données Valides :**
```json
{
  "header": {
    "office_id": "1234",
    "declaration_period": "072025",
    "counter_value_dinars": "4650.000",
    "number_of_entries": 1
  },
  "details": [
    {
      "record_type": "D",
      "office_id": "1234",
      "cashier_id": "caissier001",
      "operation_date": "30072025103045",
      "currency_amount": "1500.000",
      "currency_code": "840",
      "operation_code": "A0",
      "nature_code": 1
    }
  ]
}
```

#### **Données Invalides :**
```json
{
  "header": {
    "office_id": "9999",
    "declaration_period": "132025",
    "counter_value_dinars": "-100.000"
  },
  "details": [
    {
      "record_type": "X",
      "client_nationality": "ISR"
    }
  ]
}
```

---

## 🔧 **Configuration**

### **Variables d'Environnement :**
```env
# Base de données (si nécessaire)
DATABASE_URL="mysql://user:pass@localhost:3306/bct_validation"

# Logs
LOG_LEVEL=info

# BCT API (pour référentiels)
BCT_API_URL="https://api.bct.gov.tn"
BCT_API_KEY="your-api-key"
```

### **Démarrage du Serveur :**
```bash
# Développement
symfony server:start

# Production
php -S localhost:8000 -t public/
```

---

## 📊 **Monitoring**

### **Logs :**
- Toutes les requêtes sont loggées
- Erreurs détaillées en cas d'échec
- Métriques de performance

### **Métriques :**
- Nombre de validations par heure
- Taux de succès/échec
- Temps de réponse moyen
- Erreurs les plus fréquentes

---

*✨ API de Validation BCT - Conforme aux spécifications officielles de la Banque Centrale de Tunisie*
