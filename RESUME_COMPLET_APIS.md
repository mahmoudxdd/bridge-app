# 📋 Résumé Complet - Toutes les APIs Backend Bridge App

## 🎯 Liste Complète des Endpoints

### 🔐 Authentication APIs (`/api/auth`)
| Méthode | Endpoint | Auth | Description |
|---------|----------|------|-------------|
| POST | `/api/auth/login` | ❌ | Connexion utilisateur |
| GET | `/api/auth/me` | ✅ | Informations utilisateur connecté |
| POST | `/api/auth/register/bureau` | ✅ Admin | Créer un bureau |
| POST | `/api/auth/register/user` | ✅ Admin | Créer un utilisateur |
| GET | `/api/auth/bureaux` | ✅ Admin | Lister tous les bureaux |

### 📊 Monthly Declarations APIs (`/api/monthly-declarations`)
| Méthode | Endpoint | Auth | Description |
|---------|----------|------|-------------|
| GET | `/api/monthly-declarations/all-bureaux` | ✅ | Déclarations de tous les bureaux |
| GET | `/api/monthly-declarations/{bureauId}` | ✅ | Déclarations d'un bureau |
| GET | `/api/monthly-declarations/{bureauId}/{year}/{month}` | ✅ | Détails déclaration mensuelle |
| GET | `/api/monthly-declarations/test/{bureauId}/{year}/{month}` | ❌ | Test déclaration (public) |
| GET | `/api/monthly-declarations/operations/all` | ✅ | Toutes opérations avec filtres |

### 🔍 BCT Validation APIs (`/api/bct`)
| Méthode | Endpoint | Auth | Description |
|---------|----------|------|-------------|
| GET | `/api/bct/health` | ❌ | Vérification santé service |
| GET | `/api/bct/referentials` | ❌ | Référentiels BCT |
| POST | `/api/bct/validate` | ❌ | Validation déclaration JSON |
| POST | `/api/bct/validate-file` | ❌ | Validation fichier JSON |
| POST | `/api/bct/generate-example-pdf` | ❌ | Génération PDF exemple |

### 📋 Operations APIs (`/api/operations`)
| Méthode | Endpoint | Auth | Description |
|---------|----------|------|-------------|
| POST | `/api/operations/create` | ✅ | Créer une opération |

### 📄 Declaration Validation APIs (`/api/declaration`)
| Méthode | Endpoint | Auth | Description |
|---------|----------|------|-------------|
| POST | `/api/declaration/validate` | ❌ | Validation déclaration |
| POST | `/api/declaration/validate-file` | ❌ | Validation fichier déclaration |

### 📁 File Validation APIs (`/api/file-validation`)
| Méthode | Endpoint | Auth | Description |
|---------|----------|------|-------------|
| POST | `/api/file-validation/upload` | ✅ | Upload et validation fichier |
| GET | `/api/file-validation/files/{bureauId}` | ✅ | Liste fichiers bureau |
| GET | `/api/file-validation/file/{id}` | ✅ | Détails d'un fichier |
| GET | `/api/file-validation/files/{fileId}/validation-details` | ✅ | Détails validation |
| GET | `/api/file-validation/stats/{bureauId}` | ✅ | Statistiques fichiers |

---

## 🎯 Exemples JSON par Type d'Opération

### Achat Client (A0)
```json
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
  "client_nationality": "250",
  "country_of_origin_code": "250",
  "cashier_id": "CASH001"
}
```

### Vente Client (V0)
```json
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
  "client_nationality": "250",
  "country_of_origin_code": "250",
  "cashier_id": "CASH002"
}
```

### Achat Intermédiaire (A1)
```json
{
  "operation_type": "A1",
  "operation_date": "30012025160000",
  "currency_code": "826",
  "currency_amount": "1200.000",
  "currency_denominations": "200*6",
  "exchange_rate": "4.100",
  "dinar_counter_value": "4920.000",
  "operation_nature_code_av": "2",
  "operation_nature_code_bp": "0520",
  "client_identifier_type": "2",
  "client_identifier_code": "INTER001",
  "client_last_name": "INTERMEDIAIRE_AGREE",
  "client_first_name": "",
  "client_nationality": "788",
  "country_of_origin_code": "788",
  "cashier_id": "CASH001"
}
```

### Vente Banque (V2)
```json
{
  "operation_type": "V2",
  "operation_date": "30012025170000",
  "currency_code": "756",
  "currency_amount": "800.000",
  "currency_denominations": "200*4",
  "exchange_rate": "3.450",
  "dinar_counter_value": "2760.000",
  "operation_nature_code_av": "10",
  "operation_nature_code_bp": "0530",
  "client_identifier_type": "3",
  "client_identifier_code": "BANK001",
  "client_last_name": "BANQUE_PARTENAIRE",
  "client_first_name": "",
  "client_nationality": "756",
  "country_of_origin_code": "756",
  "cashier_id": "CASH003"
}
```

---

## 📊 Codes de Référence BCT

### Codes Devises
- `840`: USD (Dollar américain)
- `978`: EUR (Euro)
- `826`: GBP (Livre sterling)
- `756`: CHF (Franc suisse)
- `392`: JPY (Yen japonais)

### Codes Pays
- `788`: TUN (Tunisie)
- `250`: FRA (France)
- `840`: USA (États-Unis)
- `276`: DEU (Allemagne)
- `826`: GBR (Royaume-Uni)

### Types d'Opération
- `A0`: Achat auprès d'un client
- `A1`: Achat auprès d'un intermédiaire agréé
- `A2`: Achat auprès d'une banque
- `V0`: Vente à un client
- `V1`: Vente à un intermédiaire agréé
- `V2`: Vente à une banque
- `V3`: Vente à la BCT

### Codes Nature (AV)
- **Achats**: 1, 2, 3, 4, 5, 6, 7
- **Ventes**: 8, 9, 10, 11

---

## 🚀 Instructions de Test Rapide

### 1. Démarrer le Backend
```bash
cd backend
symfony server:start
```

### 2. Test Rapide avec cURL
```bash
# Health check
curl http://localhost:8000/api/bct/health

# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'

# Validation BCT
curl -X POST http://localhost:8000/api/bct/validate \
  -H "Content-Type: application/json" \
  -d @test_files/declaration_test.json
```

### 3. Import Postman
1. Importer `Bridge_App_Complete_API_Collection.postman_collection.json`
2. Importer `Bridge_App_Environment.postman_environment.json`
3. Exécuter les tests dans l'ordre

---

## ✅ Checklist de Test

- [ ] Health check fonctionne
- [ ] Référentiels récupérés
- [ ] Login admin réussi
- [ ] Token JWT valide
- [ ] Création bureau
- [ ] Création utilisateur
- [ ] Validation JSON BCT
- [ ] Upload fichier CSV
- [ ] Consultation déclarations
- [ ] Statistiques fichiers

---

*🎯 Tous les endpoints documentés avec exemples complets*
