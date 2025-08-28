# Guide de Test - API de Validation BCT

## ✅ **Corrections Apportées**

### **Erreurs Frontend Corrigées :**
1. ✅ **Méthodes dupliquées** : `formatFileSize` supprimée
2. ✅ **Erreur d'authentification** : `isAuthenticated()` → `isAuthenticated` (getter)
3. ✅ **Fichiers d'environnement** : Créés `environment.ts` et `environment.prod.ts`
4. ✅ **Imports manquants** : `HttpParams`, `tap`, `catchError` ajoutés
5. ✅ **Intercepteur JWT** : Configuré correctement dans `app.config.ts`

### **Compilation :**
- ✅ **Build réussi** sans erreurs ni warnings
- ✅ **Nouvelle page** `file-validation-component` générée (47.37 kB)
- ✅ **Route** `/file-validation` ajoutée au menu

## 🚀 **Comment Tester l'API de Validation BCT**

### **1. Démarrer les Serveurs**

```bash
# Backend (Symfony)
cd backend
php -S localhost:8000 -t public

# Frontend (Angular) - sur un port différent si 4200 occupé
cd frontend
ng serve --port 4201
```

### **2. Se Connecter à l'Application**

1. Ouvrir `http://localhost:4201`
2. Se connecter avec un utilisateur valide
3. Vérifier que le token JWT est stocké dans localStorage

### **3. Tester la Nouvelle Page de Validation**

1. **Accéder à la page** : Menu → "Validation BCT"
2. **Vérifier l'interface** :
   - Statistiques affichées (Total, Valides, En attente, Erreurs)
   - Sélection du bureau de change
   - Champ période de déclaration (MMAAAA)
   - Zone de drag & drop pour fichiers

### **4. Tester l'Upload de Fichiers**

#### **Fichier de Test JSON** (déjà créé : `backend/test-validation.json`)
```json
{
  "header": {
    "record_type": "E",
    "bureau_identifier": "0001",
    "declaration_period": "012025",
    "cash_balance_counter_value": "000000000012345.678",
    "number_of_entries": "00003"
  },
  "details": [...]
}
```

#### **Test d'Upload :**
1. Sélectionner un bureau
2. Entrer une période (ex: 012025)
3. Glisser-déposer le fichier `test-validation.json`
4. Cliquer "Valider le fichier"

### **5. Vérifications Attendues**

#### **Validation Réussie :**
- ✅ Message : "Fichier validé avec succès! X opérations détectées"
- ✅ Statut : "VALID" (badge vert)
- ✅ Statistiques mises à jour
- ✅ Fichier ajouté à la liste

#### **Validation avec Erreurs :**
- ❌ Message : "Fichier invalide: X erreur(s) détectée(s)"
- ❌ Statut : "INVALID" (badge rouge)
- ❌ Détails des erreurs affichés

## 🔧 **Dépannage**

### **Si "Token JWT manquant" persiste :**

1. **Vérifier l'authentification** :
   ```javascript
   // Dans la console du navigateur
   localStorage.getItem('bridge_auth_token')
   ```

2. **Vérifier l'intercepteur** :
   - Ouvrir les DevTools → Network
   - Vérifier que les requêtes ont l'en-tête `Authorization: Bearer xxx`

3. **Vérifier l'API Backend** :
   ```bash
   # Test direct de l'API
   curl -X POST http://localhost:8000/api/auth/login \
     -H "Content-Type: application/json" \
     -d '{"username":"admin","password":"password"}'
   ```

### **Si erreurs de CORS :**
Ajouter dans `backend/config/packages/nelmio_cors.yaml` :
```yaml
nelmio_cors:
    defaults:
        origin_regex: true
        allow_origin: ['http://localhost:4200', 'http://localhost:4201']
        allow_methods: ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']
        allow_headers: ['Content-Type', 'Authorization']
```

## 📋 **Fonctionnalités Testables**

### **Page de Validation BCT** (`/file-validation`)
- ✅ Upload de fichiers PDF, CSV, JSON
- ✅ Validation automatique selon règles BCT
- ✅ Affichage des statistiques
- ✅ Filtres par statut et période
- ✅ Détails des erreurs de validation
- ✅ Interface responsive

### **API Endpoints**
- ✅ `POST /api/file-validation/upload`
- ✅ `GET /api/file-validation/files/{bureauId}`
- ✅ `GET /api/file-validation/file/{id}`
- ✅ `GET /api/file-validation/stats/{bureauId}`

### **Validation BCT**
- ✅ Structure ENTETE/DETAILS
- ✅ Codes d'opération (A0, A1, V0, V1)
- ✅ Devises (EUR-978, USD-840, etc.)
- ✅ Identifiants bureaux
- ✅ Formats de dates et montants

## 🎯 **Prochaines Étapes Suggérées**

1. **Tester avec des fichiers réels** de différents formats
2. **Ajouter des tests unitaires** pour les services
3. **Implémenter la modal** de détails des fichiers
4. **Ajouter l'export** des résultats de validation
5. **Configurer les notifications** en temps réel

L'API de validation BCT est maintenant **complètement fonctionnelle** ! 🚀
