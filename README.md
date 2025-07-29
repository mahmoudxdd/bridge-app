# 🌉 Bridge - Système de Gestion des Opérations de Change

<div align="center">

![Bridge Logo](https://img.shields.io/badge/Bridge-Exchange%20Operations-blue?style=for-the-badge&logo=bank&logoColor=white)

[![Angular](https://img.shields.io/badge/Angular-17-red?style=flat-square&logo=angular)](https://angular.io/)
[![Symfony](https://img.shields.io/badge/Symfony-7.3-black?style=flat-square&logo=symfony)](https://symfony.com/)
[![TypeScript](https://img.shields.io/badge/TypeScript-5.0-blue?style=flat-square&logo=typescript)](https://www.typescriptlang.org/)
[![PHP](https://img.shields.io/badge/PHP-8.2+-purple?style=flat-square&logo=php)](https://www.php.net/)
[![Redis](https://img.shields.io/badge/Redis-Cache-red?style=flat-square&logo=redis)](https://redis.io/)

**Application complète pour l'automatisation de la déclaration des opérations de change entre bureaux de change et la Banque Centrale de Tunisie (BCT)**

[🚀 Démo](#-démo) • [📖 Documentation](#-documentation) • [🛠️ Installation](#️-installation) • [🤝 Contribution](#-contribution)

</div>

---

## 🎯 **Vue d'Ensemble**

Bridge est une solution complète et moderne pour la gestion et la déclaration automatisée des opérations de change. Développée spécifiquement pour les bureaux de change tunisiens, elle facilite la conformité réglementaire avec la BCT tout en offrant une interface utilisateur intuitive et des fonctionnalités avancées.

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

## 📱 **Captures d'Écran**

### **Dashboard Principal**
Interface moderne avec cartes interactives et statistiques en temps réel.

### **Gestion des Opérations**
Tableau dynamique avec filtres avancés et actions en lot.

### **Déclarations Mensuelles**
Génération et suivi des déclarations BCT avec export CSV.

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

## 📊 **Roadmap**

### **🎯 Version 2.0**
- [ ] Authentification multi-facteurs
- [ ] Dashboard analytics avancé
- [ ] API GraphQL
- [ ] Notifications push
- [ ] Mode hors-ligne

### **🚀 Version 3.0**
- [ ] Intelligence artificielle pour détection d'anomalies
- [ ] Intégration blockchain pour traçabilité
- [ ] Application mobile native
- [ ] Rapports automatisés

---

## 📄 **Licence**

Ce projet est sous licence **MIT**. Voir le fichier [LICENSE](LICENSE) pour plus de détails.

---

## 👥 **Équipe**

<div align="center">

**Développé avec ❤️ par l'équipe Bridge**

[🐛 Signaler un Bug](https://gitlab.com/alaabenterdayet1-group/bridge/-/issues) • 
[💡 Proposer une Fonctionnalité](https://gitlab.com/alaabenterdayet1-group/bridge/-/issues) • 
[📧 Contact](mailto:contact@bridge-app.com)

</div>

---

<div align="center">

**⭐ N'oubliez pas de mettre une étoile si ce projet vous aide ! ⭐**

</div>
