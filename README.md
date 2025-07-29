# 🌉 Bridge - Système de Gestion des Opérations de Change

<div align="center">

![Bridge Logo](https://img.shields.io/badge/Bridge-Exchange%20Operations-blue?style=for-the-badge&logo=bank&logoColor=white)

[![Angular](https://img.shields.io/badge/Angular-17-red?style=flat-square&logo=angular)](https://angular.io/)
[![Symfony](https://img.shields.io/badge/Symfony-7.3-black?style=flat-square&logo=symfony)](https://symfony.com/)
[![TypeScript](https://img.shields.io/badge/TypeScript-5.0-blue?style=flat-square&logo=typescript)](https://www.typescriptlang.org/)
[![PHP](https://img.shields.io/badge/PHP-8.2+-purple?style=flat-square&logo=php)](https://www.php.net/)
[![Redis](https://img.shields.io/badge/Redis-Cache-red?style=flat-square&logo=redis)](https://redis.io/)
[![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)
[![GitLab](https://img.shields.io/badge/GitLab-Repository-orange?style=flat-square&logo=gitlab)](https://gitlab.com/alaabenterdayet1-group/bridge)

**🏦 Application complète pour l'automatisation de la déclaration des opérations de change entre bureaux de change et la Banque Centrale de Tunisie (BCT)**

**🎯 Solution moderne, sécurisée et conforme aux réglementations tunisiennes**

[🚀 Démarrage Rapide](#-installation-rapide) • [📖 Documentation](#-documentation) • [🛠️ Installation](#️-installation-complète) • [🤝 Contribution](#-contribution) • [📊 Fonctionnalités](#-fonctionnalités-principales)

</div>

---

## 🎯 **Vue d'Ensemble**

Bridge est une solution complète et moderne pour la gestion et la déclaration automatisée des opérations de change. Développée spécifiquement pour les bureaux de change tunisiens, elle facilite la conformité réglementaire avec la BCT tout en offrant une interface utilisateur intuitive et des fonctionnalités avancées.

### 🚀 **Démarrage Rapide**

```bash
# 1. Cloner le repository
git clone https://gitlab.com/alaabenterdayet1-group/bridge.git
cd bridge

# 2. Backend (Symfony)
cd backend
composer install
cp .env.example .env
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# 3. Frontend (Angular)
cd ../frontend
npm install
ng serve --port 4201

# 4. Accéder à l'application
# Frontend: http://localhost:4201
# API: http://localhost:8000 (si configuré)
```

### 📊 **Aperçu des Fonctionnalités**

| 🏦 **Gestion** | 📊 **Déclarations** | 💼 **Interface** | 🔒 **Sécurité** |
|:---:|:---:|:---:|:---:|
| Opérations en temps réel | Génération automatique | Design responsive | Validation robuste |
| Filtrage avancé | Export CSV BCT | Cartes interactives | Cache Redis |
| Historique complet | Suivi des statuts | Animations fluides | Architecture sécurisée |

### ✨ **Fonctionnalités Principales**

#### 🏦 **Gestion des Opérations**
- **Suivi en temps réel** des opérations d'achat/vente de devises
- **Filtrage avancé** par période, devise, type et statut
- **Validation automatique** des données selon les règles BCT
- **Historique complet** avec traçabilité

#### 📊 **Déclarations Automatisées**
- **Génération automatique** des déclarations mensuelles
- **Export CSV** conforme aux exigences BCT
- **Validation des données** avant soumission
- **Suivi des statuts** de déclaration

#### 💼 **Interface Moderne**
- **Design responsive** adaptatif mobile/desktop
- **Cartes interactives** avec animations fluides
- **Tableaux dynamiques** avec tri et pagination
- **Notifications en temps réel**

#### 🔒 **Sécurité & Performance**
- **Cache Redis** pour optimisation des performances
- **Validation côté serveur** avec Symfony
- **Architecture modulaire** et évolutive
- **Gestion d'erreurs** robuste

---

## 🏗️ **Architecture Technique**

### **Frontend - Angular 17**
```
frontend/
├── 🎨 Components/          # Composants UI réutilisables
├── 📋 Services/           # Services de données et logique métier
├── 🎯 Models/             # Interfaces TypeScript
├── 🎨 Styles/             # SCSS modulaire et responsive
└── 📱 Assets/             # Ressources statiques
```

### **Backend - Symfony 7.3**
```
backend/
├── 🎮 Controllers/        # API REST endpoints
├── 🗃️ Entities/           # Modèles de données Doctrine
├── 🔧 Services/           # Logique métier
├── 📊 DTOs/               # Objets de transfert de données
├── ⚡ Cache/              # Système de cache Redis
└── 🔍 Validators/         # Validation des données
```

---

## 🛠️ **Installation**

### **Prérequis**
- **Node.js** 18+ et npm 9+
- **PHP** 8.2+ avec extensions (ctype, iconv, pdo)
- **Composer** 2.0+
- **Redis** 6.0+ (optionnel, pour le cache)
- **Git** pour le versioning

### **🚀 Installation Rapide**

#### 1. **Cloner le Repository**
```bash
git clone https://gitlab.com/alaabenterdayet1-group/bridge.git
cd bridge
```

#### 2. **Backend Setup**
```bash
cd backend
composer install
cp .env.example .env
# Configurer la base de données dans .env
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console cache:clear
```

#### 3. **Frontend Setup**
```bash
cd ../frontend
npm install
ng serve --port 4201
```

#### 4. **Accès à l'Application**
- **Frontend** : http://localhost:4201
- **API Backend** : http://localhost:8000 (si configuré)

---

## 📱 **Captures d'Écran & Interface**

### **🎨 Interface Moderne**

#### **📊 Cartes d'Information Interactives**
```
┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐
│ 📊 Statut   │ │ 📋 Total    │ │ 💰 Total    │ │ 💸 Total    │
│ Déclaration │ │ Opérations  │ │ Achats      │ │ Ventes      │
│             │ │             │ │             │ │             │
│ [Validée]   │ │     25      │ │ 18,571 TND  │ │ 5,092 TND   │
└─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘
```

#### **📋 Gestion des Opérations**
- **Tableau dynamique** avec tri et pagination
- **Filtres avancés** par période, devise, type et statut
- **Actions en lot** : sélection multiple et déclaration groupée
- **Popup détaillé** pour chaque opération avec bouton "Déclarer"

#### **📊 Déclarations Mensuelles**
- **Vue d'ensemble** des déclarations par mois/année
- **Génération automatique** avec validation des données
- **Export CSV** conforme aux exigences BCT
- **Suivi des statuts** : Brouillon → Soumise → Validée

#### **🎯 Fonctionnalités Visuelles**
- **Design responsive** : Adaptation mobile/tablet/desktop
- **Animations fluides** : Hover effects et transitions
- **Icônes expressives** : 📊📋💰💸 pour identification rapide
- **Thème moderne** : Gradients et effets de profondeur

---

## 🎯 **Utilisation**

### **1. Gestion des Opérations**
```typescript
// Filtrer les opérations par période
const operations = await operationService.getOperations({
  mois: 7,
  annee: 2025,
  devise: 'EUR',
  statut: 'VALIDEE'
});
```

### **2. Génération de Déclarations**
```typescript
// Créer une déclaration mensuelle
const declaration = await declarationService.genererDeclaration(
  bureauId, 
  mois, 
  annee
);
```

### **3. Export de Données**
```typescript
// Exporter au format CSV
const csvData = await exportService.exporterDeclaration(declarationId);
```

---

## 🔧 **Configuration**

### **Variables d'Environnement**

#### **Backend (.env)**
```env
# Base de données
DATABASE_URL="mysql://user:password@127.0.0.1:3306/bridge_db"

# Redis Cache
REDIS_URL="redis://localhost:6379"

# Environnement
APP_ENV=dev
APP_SECRET=your-secret-key
```

#### **Frontend (environment.ts)**
```typescript
export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api',
  features: {
    enableCache: true,
    enableNotifications: true
  }
};
```

---

## 🧪 **Tests**

### **Frontend**
```bash
cd frontend
npm run test              # Tests unitaires
npm run test:coverage     # Couverture de code
npm run e2e              # Tests end-to-end
```

### **Backend**
```bash
cd backend
php bin/phpunit          # Tests unitaires
composer cs-fix          # Code style
```

---

## 📚 **Documentation**

### **Guides Détaillés**
- 📋 [Guide des Déclarations](frontend/README-DECLARATIONS.md)
- 🎨 [Design System](frontend/MODERN-CARDS-REDESIGN.md)
- 🔧 [Configuration Redis](backend/README-Redis.md)
- 📱 [Responsive Design](frontend/CARDS-SIZE-OPTIMIZATION.md)

### **API Documentation**
- **Endpoints** : `/api/docs` (Swagger/OpenAPI)
- **Modèles** : Documentation des DTOs et entités
- **Exemples** : Cas d'usage et intégrations

---

## 🤝 **Contribution**

### **Workflow de Contribution**
1. **Fork** le projet
2. **Créer** une branche feature (`git checkout -b feature/nouvelle-fonctionnalite`)
3. **Commit** les changements (`git commit -m 'Ajout nouvelle fonctionnalité'`)
4. **Push** vers la branche (`git push origin feature/nouvelle-fonctionnalite`)
5. **Créer** une Merge Request

### **Standards de Code**
- **Frontend** : Angular Style Guide + ESLint
- **Backend** : PSR-12 + PHP CS Fixer
- **Git** : Conventional Commits
- **Tests** : Couverture minimale 80%

---

## 📊 **Statut du Projet**

### **✅ Version Actuelle : 1.0.0**

| Composant | Statut | Version | Couverture |
|:----------|:------:|:-------:|:----------:|
| 🎨 Frontend Angular | ✅ Stable | 17.x | 85% |
| ⚙️ Backend Symfony | ✅ Stable | 7.3 | 90% |
| 🗃️ Base de données | ✅ Prêt | MySQL/PostgreSQL | - |
| 🚀 CI/CD Pipeline | ✅ Configuré | GitLab | - |
| 📚 Documentation | ✅ Complète | - | 100% |

### **🎯 Fonctionnalités Implémentées**
- ✅ **Gestion complète des opérations** de change
- ✅ **Déclarations mensuelles** automatisées
- ✅ **Export CSV** conforme BCT
- ✅ **Interface responsive** moderne
- ✅ **Cartes interactives** avec animations
- ✅ **Filtrage avancé** et recherche
- ✅ **Validation des données** robuste
- ✅ **Cache Redis** pour performance

---

## 🚀 **Roadmap**

### **🎯 Version 2.0 - Q2 2025**
- [ ] **Authentification multi-facteurs** (2FA)
- [ ] **Dashboard analytics** avancé avec graphiques
- [ ] **API GraphQL** pour intégrations
- [ ] **Notifications push** en temps réel
- [ ] **Mode hors-ligne** avec synchronisation

### **🌟 Version 3.0 - Q4 2025**
- [ ] **Intelligence artificielle** pour détection d'anomalies
- [ ] **Intégration blockchain** pour traçabilité
- [ ] **Application mobile native** iOS/Android
- [ ] **Rapports automatisés** et alertes
- [ ] **Multi-tenant** pour plusieurs bureaux

---

## 📄 **Licence & Légal**

### **📜 Licence**
Ce projet est sous licence **MIT**. Voir le fichier [LICENSE](LICENSE) pour plus de détails.

### **⚖️ Conformité**
- ✅ **Conforme BCT** : Respect des réglementations tunisiennes
- ✅ **RGPD** : Protection des données personnelles
- ✅ **Sécurité** : Chiffrement et validation des données
- ✅ **Audit** : Traçabilité complète des opérations

---

## 👥 **Équipe & Support**

<div align="center">

### **🚀 Développé avec ❤️ par l'équipe Bridge**

**Une solution moderne pour les bureaux de change tunisiens**

</div>

### **📞 Support & Contact**

| Type | Lien | Description |
|:-----|:-----|:------------|
| 🐛 **Bugs** | [Issues GitLab](https://gitlab.com/alaabenterdayet1-group/bridge/-/issues) | Signaler des bugs ou problèmes |
| 💡 **Fonctionnalités** | [Feature Requests](https://gitlab.com/alaabenterdayet1-group/bridge/-/issues) | Proposer de nouvelles fonctionnalités |
| 📚 **Documentation** | [Wiki GitLab](https://gitlab.com/alaabenterdayet1-group/bridge/-/wikis/home) | Guides et documentation détaillée |
| 💬 **Discussions** | [GitLab Discussions](https://gitlab.com/alaabenterdayet1-group/bridge/-/issues) | Questions et discussions |
| 📧 **Contact Direct** | [Email](mailto:contact@bridge-app.com) | Support professionnel |

### **🤝 Communauté**

- **⭐ Star** le projet si il vous aide
- **🍴 Fork** pour contribuer au développement
- **📢 Partagez** avec d'autres bureaux de change
- **📝 Contribuez** à la documentation

---

<div align="center">

### **🌟 Merci d'utiliser Bridge ! 🌟**

**Ensemble, modernisons les opérations de change en Tunisie**

[![GitLab Stars](https://img.shields.io/badge/⭐-Star%20this%20repo-yellow?style=for-the-badge)](https://gitlab.com/alaabenterdayet1-group/bridge)
[![Follow](https://img.shields.io/badge/👥-Follow%20Updates-blue?style=for-the-badge)](https://gitlab.com/alaabenterdayet1-group/bridge)

**🏦 Bridge - Votre partenaire pour la conformité BCT 🇹🇳**

---

*Dernière mise à jour : Janvier 2025 • Version 1.0.0*

</div>
