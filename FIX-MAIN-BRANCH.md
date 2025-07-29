# 🔧 **Fix: Transférer le Projet vers la Branche Main**

## ⚠️ **Problème Actuel**

Le projet complet est dans la branche `temp-main` et `new-main`, mais nous voulons tout dans la branche `main` comme branche principale.

---

## ✅ **Solution Étape par Étape**

### **📍 Étape 1: Accéder aux Paramètres GitLab**

J'ai ouvert la page des paramètres GitLab. Voici ce qu'il faut faire :

1. **Aller dans Repository Settings** : https://gitlab.com/alaabenterdayet1-group/bridge/-/settings/repository

### **📍 Étape 2: Supprimer la Protection de la Branche Main**

1. **Scroll down** jusqu'à "Protected branches"
2. **Expand** la section "Protected branches"
3. **Trouver** la branche `main` dans la liste
4. **Cliquer** sur le bouton "Unprotect" à côté de `main`
5. **Confirmer** la suppression de la protection

### **📍 Étape 3: Changer la Branche par Défaut**

1. **Scroll up** jusqu'à "Default branch"
2. **Expand** la section "Default branch"
3. **Sélectionner** `new-main` comme branche par défaut
4. **Cliquer** sur "Save changes"
5. **Confirmer** le changement

### **📍 Étape 4: Supprimer l'Ancienne Branche Main**

1. **Aller dans** Repository → Branches : https://gitlab.com/alaabenterdayet1-group/bridge/-/branches
2. **Trouver** la branche `main` (l'ancienne avec peu de contenu)
3. **Cliquer** sur l'icône de suppression (🗑️) à côté de `main`
4. **Confirmer** la suppression

### **📍 Étape 5: Renommer new-main en main**

Malheureusement, GitLab ne permet pas de renommer directement les branches via l'interface. Nous devons le faire via Git :

```bash
# Supprimer l'ancienne branche main locale
git branch -D main

# Créer une nouvelle branche main à partir de new-main
git checkout -b main new-main

# Pousser la nouvelle branche main
git push origin main

# Configurer main comme branche par défaut dans GitLab
# (via l'interface web)

# Supprimer les branches temporaires
git push origin --delete new-main
git push origin --delete temp-main
```

---

## 🚀 **Méthode Alternative Plus Simple**

### **Option A: Via l'Interface GitLab**

1. **Créer une Merge Request** de `new-main` vers `main`
2. **Forcer le merge** en supprimant la protection temporairement
3. **Restaurer la protection** après le merge

### **Option B: Via Git (Recommandé)**

Exécutons ces commandes maintenant :

```bash
# 1. Supprimer la protection de main sur GitLab d'abord
# 2. Puis exécuter ces commandes :

# Récupérer toutes les branches
git fetch origin

# Supprimer l'ancienne branche main locale
git branch -D main

# Créer une nouvelle branche main à partir de new-main
git checkout new-main
git checkout -b main

# Forcer le push vers main (après avoir supprimé la protection)
git push origin main --force

# Configurer le tracking
git branch --set-upstream-to=origin/main main
```

---

## 📋 **Checklist des Actions**

### **Sur GitLab (Interface Web):**
- [ ] **Supprimer** la protection de la branche `main`
- [ ] **Changer** la branche par défaut vers `new-main` temporairement
- [ ] **Supprimer** l'ancienne branche `main` vide
- [ ] **Restaurer** la protection sur la nouvelle branche `main`
- [ ] **Configurer** `main` comme branche par défaut finale

### **En Local (Git):**
- [ ] **Supprimer** la branche `main` locale
- [ ] **Créer** une nouvelle branche `main` depuis `new-main`
- [ ] **Pousser** la nouvelle branche `main`
- [ ] **Supprimer** les branches temporaires
- [ ] **Vérifier** que tout fonctionne

---

## 🔧 **Commandes Git à Exécuter**

### **Après avoir supprimé la protection sur GitLab :**

```bash
# Étape 1: Préparer les branches locales
git fetch origin
git checkout new-main
git branch -D main

# Étape 2: Créer la nouvelle branche main
git checkout -b main

# Étape 3: Pousser vers GitLab (sans protection)
git push origin main --force

# Étape 4: Configurer le tracking
git branch --set-upstream-to=origin/main main

# Étape 5: Nettoyer les branches temporaires
git push origin --delete new-main
git push origin --delete temp-main
git branch -D temp-main

# Étape 6: Vérifier le résultat
git status
git log --oneline -5
```

---

## 🎯 **Résultat Final Attendu**

### **Structure GitLab :**
```
bridge/
└── 🌿 main (branche par défaut, protégée)
    ├── 📖 README.md
    ├── 📋 CHANGELOG.md
    ├── 🤝 CONTRIBUTING.md
    ├── 📄 LICENSE
    ├── 🔧 .gitignore
    ├── 🚀 .gitlab-ci.yml
    ├── 📚 BRANCH-MIGRATION-GUIDE.md
    ├── 📊 DEPLOYMENT-SUMMARY.md
    ├── 🎨 frontend/
    └── ⚙️ backend/
```

### **Branches Supprimées :**
- ❌ `temp-main` (supprimée)
- ❌ `new-main` (supprimée)
- ❌ Ancienne `main` vide (supprimée)

### **Configuration Finale :**
- ✅ **Branche par défaut** : `main`
- ✅ **Protection activée** sur `main`
- ✅ **Tout le projet** dans `main`
- ✅ **Historique complet** préservé

---

## ⚡ **Actions Immédiates**

### **1. Sur GitLab (MAINTENANT) :**
1. **Aller** dans Settings → Repository
2. **Supprimer** la protection de `main`
3. **Changer** la branche par défaut vers `new-main`

### **2. En Local (APRÈS) :**
```bash
# Exécuter ces commandes une fois la protection supprimée
git fetch origin
git checkout new-main
git branch -D main
git checkout -b main
git push origin main --force
git branch --set-upstream-to=origin/main main
```

### **3. Sur GitLab (FINALISER) :**
1. **Configurer** `main` comme branche par défaut
2. **Restaurer** la protection sur `main`
3. **Supprimer** `new-main` et `temp-main`

---

## 🎉 **Une fois terminé :**

- ✅ **Tout le projet** sera dans la branche `main`
- ✅ **Branche par défaut** configurée correctement
- ✅ **Protection** restaurée
- ✅ **Branches temporaires** supprimées
- ✅ **Historique complet** préservé

**Le projet sera enfin correctement organisé avec tout dans la branche `main` !** 🚀
