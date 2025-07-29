# 🔄 **Guide de Migration vers la Branche Main**

## 🎯 **Objectif**

Migrer tout le contenu du projet de la branche `master` vers la branche `main` pour suivre les conventions modernes de Git.

---

## 📋 **Étapes Réalisées**

### ✅ **1. Préparation Locale**
```bash
# Renommer la branche locale master en main
git branch -m master main

# Supprimer la branche master distante
git push origin --delete master
```

### ✅ **2. Création de la Branche Temporaire**
```bash
# Créer une branche temporaire avec tout le contenu
git checkout -b temp-main

# Pousser la branche temporaire
git push origin temp-main
```

---

## 🚀 **Prochaines Étapes à Faire sur GitLab**

### **📝 Étape 1: Créer une Merge Request**

1. **Aller sur GitLab** : https://gitlab.com/alaabenterdayet1-group/bridge
2. **Cliquer sur "Merge Requests"** dans le menu de gauche
3. **Cliquer sur "New merge request"**
4. **Configurer la MR** :
   - **Source branch** : `temp-main`
   - **Target branch** : `main`
   - **Title** : `🔄 Migrate complete project from master to main`
   - **Description** :
   ```markdown
   ## 🎯 Migration vers Main
   
   Cette merge request migre tout le contenu du projet vers la branche `main` 
   pour suivre les conventions modernes de Git.
   
   ### ✨ Contenu Migré
   - ✅ Application Angular 17 complète
   - ✅ Backend Symfony 7.3
   - ✅ Documentation complète (README, CONTRIBUTING, etc.)
   - ✅ Configuration CI/CD
   - ✅ Historique des commits préservé
   
   ### 📊 Commits Inclus
   - 🎉 Initial commit: Bridge - Exchange Operations Management System
   - 📚 docs: Add comprehensive project documentation
   - 🚀 ci: Add comprehensive GitLab CI/CD pipeline
   
   Cette MR remplace le contenu minimal de `main` par le projet complet.
   ```

### **📝 Étape 2: Merger la Request**

1. **Reviewer le contenu** de la merge request
2. **Approuver** la merge request
3. **Merger** avec l'option "Merge commit" ou "Squash and merge"
4. **Supprimer** la branche `temp-main` après le merge

### **📝 Étape 3: Configurer Main comme Branche par Défaut**

1. **Aller dans Settings** > **Repository**
2. **Expand "Default branch"**
3. **Sélectionner `main`** comme branche par défaut
4. **Sauvegarder** les changements

### **📝 Étape 4: Protection de la Branche Main**

1. **Aller dans Settings** > **Repository**
2. **Expand "Protected branches"**
3. **Configurer la protection** pour `main` :
   - ✅ **Push** : Maintainers only
   - ✅ **Merge** : Maintainers only
   - ✅ **Force push** : Disabled
   - ✅ **Code owner approval** : Optional

---

## 🔧 **Nettoyage Local Après Migration**

### **Une fois la MR mergée sur GitLab :**

```bash
# Récupérer les dernières modifications
git fetch origin

# Supprimer la branche temporaire locale
git branch -D temp-main

# Supprimer la branche temporaire distante
git push origin --delete temp-main

# Se positionner sur main et la mettre à jour
git checkout main
git pull origin main

# Configurer le tracking de la branche main
git branch --set-upstream-to=origin/main main

# Vérifier que tout est correct
git status
git log --oneline -5
```

---

## 📊 **Résultat Final Attendu**

### **🎯 Structure GitLab**
```
bridge/
├── 🌿 main (branche par défaut)
│   ├── 📖 README.md
│   ├── 📋 CHANGELOG.md
│   ├── 🤝 CONTRIBUTING.md
│   ├── 📄 LICENSE
│   ├── 🔧 .gitignore
│   ├── 🚀 .gitlab-ci.yml
│   ├── 🎨 frontend/
│   ├── ⚙️ backend/
│   └── 📚 Documentation/
│
└── 🗑️ master (supprimée)
```

### **📈 Avantages de la Migration**
- ✅ **Convention moderne** : Utilisation de `main` au lieu de `master`
- ✅ **Branche unique** : Tout le projet dans `main`
- ✅ **Historique préservé** : Tous les commits conservés
- ✅ **CI/CD fonctionnel** : Pipeline configuré sur `main`
- ✅ **Documentation complète** : Accessible depuis la branche principale

---

## 🔗 **Liens Utiles**

### **GitLab URLs**
- **Repository** : https://gitlab.com/alaabenterdayet1-group/bridge
- **Merge Requests** : https://gitlab.com/alaabenterdayet1-group/bridge/-/merge_requests
- **Settings** : https://gitlab.com/alaabenterdayet1-group/bridge/-/settings/repository

### **Commandes Git de Référence**
```bash
# Voir toutes les branches
git branch -a

# Voir l'historique
git log --oneline --graph --all

# Vérifier le remote
git remote -v

# Voir le statut
git status
```

---

## ⚠️ **Notes Importantes**

### **🔒 Sécurité**
- La branche `main` sera protégée contre les force push
- Seuls les maintainers pourront merger directement
- Les contributions se feront via merge requests

### **🔄 Workflow Futur**
```bash
# Pour les nouvelles fonctionnalités
git checkout main
git pull origin main
git checkout -b feature/nouvelle-fonctionnalite
# ... développement ...
git push origin feature/nouvelle-fonctionnalite
# Créer une MR sur GitLab
```

### **👥 Équipe**
- Informer l'équipe du changement de branche par défaut
- Mettre à jour les scripts de déploiement si nécessaire
- Vérifier les intégrations externes (CI/CD, webhooks, etc.)

---

**🎉 Une fois ces étapes terminées, le projet sera entièrement migré vers la branche `main` !**

**La branche `main` contiendra tout le projet avec l'historique complet et sera configurée comme branche par défaut.**
