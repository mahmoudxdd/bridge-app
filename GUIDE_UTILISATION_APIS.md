# 🎯 Guide d'Utilisation Complet - APIs Bridge App

## 📦 Fichiers Créés pour les Tests

### 📚 Documentation Complète
1. **`DOCUMENTATION_API_COMPLETE.md`** - Documentation détaillée de tous les endpoints
2. **`EXEMPLES_TESTS_API.md`** - Exemples cURL et cas d'erreur
3. **`RESUME_COMPLET_APIS.md`** - Résumé avec codes de référence BCT
4. **`README_TESTS_API.md`** - Guide d'utilisation des tests

### 🔧 Collections Postman
5. **`Bridge_App_Complete_API_Collection.postman_collection.json`** - Collection Postman complète
6. **`Bridge_App_Environment.postman_environment.json`** - Variables d'environnement

### 📁 Fichiers de Test
7. **`test_files/declaration_test.json`** - Exemple JSON pour validation BCT
8. **`test_files/declaration_test.csv`** - Exemple CSV pour upload
9. **`test_files/operation_examples.json`** - Exemples pour tous types d'opérations
10. **`test_api_script.php`** - Script de test automatisé PHP

---

## 🚀 Démarrage en 3 Étapes

### Étape 1: Préparer le Backend
```bash
cd backend
symfony server:start
# Serveur disponible sur http://localhost:8000
```

### Étape 2: Importer dans Postman
1. Ouvrir Postman
2. File → Import → `Bridge_App_Complete_API_Collection.postman_collection.json`
3. File → Import → `Bridge_App_Environment.postman_environment.json`
4. Sélectionner l'environnement "Bridge App Environment"

### Étape 3: Exécuter les Tests
1. Commencer par "🔍 Health & Referentials"
2. Puis "🔐 Authentication" → Login (récupère automatiquement le token)
3. Continuer avec les autres dossiers dans l'ordre

---

## 📋 Résumé des 23 Endpoints Documentés

### 🔐 Authentication (5 endpoints)
- `POST /api/auth/login` - Connexion
- `GET /api/auth/me` - Info utilisateur
- `POST /api/auth/register/bureau` - Créer bureau (Admin)
- `POST /api/auth/register/user` - Créer utilisateur (Admin)
- `GET /api/auth/bureaux` - Lister bureaux (Admin)

### 📊 Monthly Declarations (5 endpoints)
- `GET /api/monthly-declarations/all-bureaux` - Toutes déclarations
- `GET /api/monthly-declarations/{bureauId}` - Déclarations bureau
- `GET /api/monthly-declarations/{bureauId}/{year}/{month}` - Détails mensuel
- `GET /api/monthly-declarations/test/{bureauId}/{year}/{month}` - Test public
- `GET /api/monthly-declarations/operations/all` - Toutes opérations

### 🔍 BCT Validation (5 endpoints)
- `GET /api/bct/health` - Santé service
- `GET /api/bct/referentials` - Référentiels BCT
- `POST /api/bct/validate` - Validation JSON
- `POST /api/bct/validate-file` - Validation fichier
- `POST /api/bct/generate-example-pdf` - Génération PDF

### 📋 Operations (1 endpoint)
- `POST /api/operations/create` - Créer opération

### 📄 Declaration Validation (2 endpoints)
- `POST /api/declaration/validate` - Validation déclaration
- `POST /api/declaration/validate-file` - Validation fichier déclaration

### 📁 File Validation (5 endpoints)
- `POST /api/file-validation/upload` - Upload fichier
- `GET /api/file-validation/files/{bureauId}` - Liste fichiers
- `GET /api/file-validation/file/{id}` - Détails fichier
- `GET /api/file-validation/files/{fileId}/validation-details` - Détails validation
- `GET /api/file-validation/stats/{bureauId}` - Statistiques

---

## 🎯 Tests Recommandés par Ordre

### 1. Tests de Base (Sans Authentification)
```bash
# Health check
GET /api/bct/health

# Référentiels
GET /api/bct/referentials

# Validation BCT simple
POST /api/bct/validate (avec declaration_test.json)
```

### 2. Authentification
```bash
# Login admin
POST /api/auth/login
{
  "username": "admin",
  "password": "admin123"
}

# Vérifier utilisateur connecté
GET /api/auth/me
```

### 3. Gestion Administrative (Admin seulement)
```bash
# Lister bureaux
GET /api/auth/bureaux

# Créer nouveau bureau
POST /api/auth/register/bureau

# Créer utilisateur
POST /api/auth/register/user
```

### 4. Opérations et Déclarations
```bash
# Créer opération
POST /api/operations/create

# Consulter déclarations
GET /api/monthly-declarations/{bureauId}

# Détails mensuel
GET /api/monthly-declarations/{bureauId}/2025/1
```

### 5. Validation de Fichiers
```bash
# Upload fichier CSV
POST /api/file-validation/upload

# Consulter fichiers
GET /api/file-validation/files/{bureauId}

# Statistiques
GET /api/file-validation/stats/{bureauId}
```

---

## 🔧 Réponses Types

### ✅ Succès Standard
```json
{
  "success": true,
  "message": "Opération réussie",
  "data": { ... }
}
```

### ❌ Erreur Standard
```json
{
  "success": false,
  "message": "Description de l'erreur",
  "errors": { ... }
}
```

### 🔍 Validation BCT
```json
{
  "is_valid": true/false,
  "errors": [...],
  "warnings": [...],
  "summary": { ... }
}
```

---

## 🎉 Résultat Final

Vous disposez maintenant de:

✅ **Documentation complète** de 23 endpoints  
✅ **Collection Postman** prête à l'emploi  
✅ **Exemples JSON** pour tous les cas d'usage  
✅ **Fichiers de test** (JSON, CSV)  
✅ **Script de test automatisé** PHP  
✅ **Codes de référence BCT** complets  
✅ **Gestion d'erreurs** documentée  
✅ **Workflow de test** étape par étape  

---

## 🚀 Prochaines Étapes

1. **Démarrer le backend**: `symfony server:start`
2. **Importer dans Postman**: Collections + Environnement
3. **Tester**: Suivre l'ordre recommandé
4. **Valider**: Vérifier toutes les réponses
5. **Documenter**: Ajouter vos propres cas de test

---

*🎯 Toutes les APIs Bridge App sont maintenant documentées et prêtes pour les tests Postman!*
