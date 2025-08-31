# 🧪 Guide Complet des Tests API - Bridge App

## 📋 Fichiers Créés

### 📚 Documentation
- `DOCUMENTATION_API_COMPLETE.md` - Documentation complète de toutes les APIs
- `EXEMPLES_TESTS_API.md` - Exemples de tests avec cURL et cas d'erreur
- `RESUME_COMPLET_APIS.md` - Résumé de tous les endpoints avec codes de référence

### 🔧 Collections Postman
- `Bridge_App_Complete_API_Collection.postman_collection.json` - Collection complète
- `Bridge_App_Environment.postman_environment.json` - Variables d'environnement

### 📁 Fichiers de Test
- `test_files/declaration_test.json` - Exemple JSON pour validation BCT
- `test_files/declaration_test.csv` - Exemple CSV pour upload
- `test_api_script.php` - Script de test automatisé

---

## 🚀 Démarrage Rapide

### 1. Préparer l'Environnement
```bash
# Démarrer le backend
cd backend
symfony server:start

# Le serveur sera disponible sur http://localhost:8000
```

### 2. Tests avec Postman
```bash
# 1. Importer la collection
File → Import → Bridge_App_Complete_API_Collection.postman_collection.json

# 2. Importer l'environnement
File → Import → Bridge_App_Environment.postman_environment.json

# 3. Sélectionner l'environnement "Bridge App Environment"

# 4. Exécuter les tests dans l'ordre:
#    - 🔍 Health & Referentials
#    - 🔐 Authentication (commencer par Login)
#    - 📊 Monthly Declarations
#    - 🔍 BCT Validation
#    - 📋 Operations
#    - 📄 Declaration Validation
#    - 📁 File Validation
```

### 3. Tests Automatisés
```bash
# Exécuter le script de test
php test_api_script.php
```

---

## 📊 Endpoints par Catégorie

### 🔐 Authentication (5 endpoints)
- Login, Get User Info, Register Bureau, Register User, List Bureaux

### 📊 Monthly Declarations (5 endpoints)
- All Bureaux, Bureau Declarations, Declaration Details, Test Details, All Operations

### 🔍 BCT Validation (5 endpoints)
- Health, Referentials, Validate JSON, Validate File, Generate PDF

### 📋 Operations (1 endpoint)
- Create Operation

### 📄 Declaration Validation (2 endpoints)
- Validate Declaration, Validate Declaration File

### 📁 File Validation (5 endpoints)
- Upload File, Files List, File Details, Validation Details, File Stats

**Total: 23 endpoints documentés**

---

## 🎯 Cas de Test Essentiels

### Test 1: Workflow Complet
```bash
# 1. Health check
curl http://localhost:8000/api/bct/health

# 2. Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'

# 3. Validation BCT
curl -X POST http://localhost:8000/api/bct/validate \
  -H "Content-Type: application/json" \
  -d @test_files/declaration_test.json

# 4. Créer opération (avec token)
curl -X POST http://localhost:8000/api/operations/create \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d @test_files/operation_example.json
```

### Test 2: Gestion d'Erreurs
```bash
# Login avec mauvais mot de passe
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"wrong"}'

# Accès sans token
curl http://localhost:8000/api/auth/me

# Validation avec JSON invalide
curl -X POST http://localhost:8000/api/bct/validate \
  -H "Content-Type: application/json" \
  -d '{"invalid": "json"}'
```

---

## 📋 Checklist de Validation

### ✅ Tests de Base
- [ ] Health check répond avec status "healthy"
- [ ] Référentiels contiennent les codes devises
- [ ] Login admin fonctionne
- [ ] Token JWT est généré

### ✅ Tests Fonctionnels
- [ ] Création bureau réussie
- [ ] Création utilisateur réussie
- [ ] Validation BCT accepte JSON valide
- [ ] Validation BCT rejette JSON invalide
- [ ] Upload fichier fonctionne
- [ ] Consultation déclarations fonctionne

### ✅ Tests de Sécurité
- [ ] Endpoints protégés rejettent sans token
- [ ] Permissions bureau respectées
- [ ] Validation des données d'entrée
- [ ] Gestion des erreurs appropriée

---

## 🔧 Dépannage

### Problèmes Courants

#### Erreur 500 - Serveur
```bash
# Vérifier les logs Symfony
tail -f backend/var/log/dev.log
```

#### Token JWT Invalide
```bash
# Régénérer le token
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'
```

#### Base de Données
```bash
# Réinitialiser la base
cd backend
php bin/console doctrine:database:drop --force
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
```

---

## 📞 Support

### Logs Utiles
- `backend/var/log/dev.log` - Logs de développement
- `backend/var/log/prod.log` - Logs de production

### Commandes Debug
```bash
# Vérifier les routes
php bin/console debug:router

# Vérifier la configuration
php bin/console debug:config

# Vérifier les services
php bin/console debug:container
```

---

## 🎉 Résultat Attendu

Après avoir suivi ce guide, vous devriez avoir:
- ✅ Toutes les APIs testées et fonctionnelles
- ✅ Collection Postman prête à l'emploi
- ✅ Exemples JSON pour tous les cas d'usage
- ✅ Scripts de test automatisés
- ✅ Documentation complète des réponses

---

*🚀 Bridge App APIs - Prêt pour la production!*
