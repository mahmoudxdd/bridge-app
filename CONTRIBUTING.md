# 🤝 Guide de Contribution - Bridge

Merci de votre intérêt pour contribuer au projet Bridge ! Ce guide vous aidera à contribuer efficacement.

## 🚀 Comment Contribuer

### 1. **Fork et Clone**
```bash
# Fork le projet sur GitLab
# Puis cloner votre fork
git clone https://gitlab.com/VOTRE-USERNAME/bridge.git
cd bridge
```

### 2. **Configuration de l'Environnement**
```bash
# Backend
cd backend
composer install
cp .env.example .env
# Configurer la base de données

# Frontend
cd ../frontend
npm install
```

### 3. **Créer une Branche**
```bash
git checkout -b feature/nom-de-votre-fonctionnalite
# ou
git checkout -b fix/nom-du-bug
```

## 📋 Types de Contributions

### ✨ **Nouvelles Fonctionnalités**
- Nouvelles fonctionnalités pour l'interface utilisateur
- Améliorations de l'API backend
- Optimisations de performance
- Intégrations avec des services externes

### 🐛 **Corrections de Bugs**
- Corrections de bugs dans le frontend
- Corrections de bugs dans le backend
- Améliorations de la sécurité
- Corrections de documentation

### 📚 **Documentation**
- Amélioration du README
- Ajout de guides d'utilisation
- Documentation de l'API
- Exemples de code

### 🎨 **Design et UX**
- Améliorations de l'interface utilisateur
- Optimisations responsive
- Nouvelles animations
- Améliorations d'accessibilité

## 🔧 Standards de Code

### **Frontend (Angular/TypeScript)**
```typescript
// Utiliser des noms descriptifs
export interface OperationDeChange {
  id: string;
  dateOperation: Date;
  typeOperation: 'ACHAT' | 'VENTE';
  montantDevise: number;
}

// Composants avec documentation
/**
 * Composant pour afficher les opérations de change
 * @example
 * <app-operations-list [operations]="operations"></app-operations-list>
 */
@Component({
  selector: 'app-operations-list',
  templateUrl: './operations-list.component.html'
})
export class OperationsListComponent {
  // Code ici
}
```

### **Backend (Symfony/PHP)**
```php
<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Contrôleur pour la gestion des opérations de change
 */
class OperationController extends AbstractController
{
    /**
     * Récupère les opérations pour une période donnée
     */
    public function getOperations(int $mois, int $annee): JsonResponse
    {
        // Code ici
    }
}
```

### **CSS/SCSS**
```scss
// Utiliser des classes BEM
.operation-card {
  &__header {
    display: flex;
    justify-content: space-between;
  }
  
  &__content {
    padding: 1rem;
  }
  
  &--highlighted {
    border: 2px solid var(--primary-color);
  }
}
```

## 🧪 Tests

### **Frontend**
```bash
cd frontend
npm run test              # Tests unitaires
npm run test:coverage     # Couverture de code
npm run e2e              # Tests end-to-end
npm run lint             # Vérification du code
```

### **Backend**
```bash
cd backend
php bin/phpunit          # Tests unitaires
composer cs-fix          # Correction du style de code
composer analyze         # Analyse statique
```

## 📝 Processus de Merge Request

### 1. **Avant de Soumettre**
- [ ] Tests passent
- [ ] Code respecte les standards
- [ ] Documentation mise à jour
- [ ] Pas de conflits avec master

### 2. **Description de la MR**
```markdown
## 🎯 Objectif
Description claire de ce que fait cette MR

## 🔧 Changements
- [ ] Ajout de la fonctionnalité X
- [ ] Correction du bug Y
- [ ] Mise à jour de la documentation Z

## 🧪 Tests
- [ ] Tests unitaires ajoutés/mis à jour
- [ ] Tests manuels effectués
- [ ] Pas de régression détectée

## 📸 Captures d'écran
(Si applicable)

## 📋 Checklist
- [ ] Code testé localement
- [ ] Documentation mise à jour
- [ ] Pas de console.log oubliés
- [ ] Respect des conventions de nommage
```

### 3. **Review Process**
- Au moins 1 approbation requise
- Tous les tests CI doivent passer
- Pas de conflits avec la branche master
- Code review constructif

## 🎨 Guidelines UI/UX

### **Design System**
- Utiliser les couleurs définies dans `styles.scss`
- Respecter l'espacement (multiples de 4px)
- Animations fluides (300ms max)
- Responsive mobile-first

### **Accessibilité**
- Contraste minimum 4.5:1
- Navigation au clavier
- Attributs ARIA appropriés
- Textes alternatifs pour les images

## 🐛 Signaler un Bug

### **Template de Bug Report**
```markdown
## 🐛 Description du Bug
Description claire et concise du bug

## 🔄 Étapes pour Reproduire
1. Aller à '...'
2. Cliquer sur '...'
3. Faire défiler jusqu'à '...'
4. Voir l'erreur

## ✅ Comportement Attendu
Ce qui devrait se passer

## ❌ Comportement Actuel
Ce qui se passe réellement

## 📱 Environnement
- OS: [ex: Windows 10]
- Navigateur: [ex: Chrome 91]
- Version: [ex: 1.2.3]

## 📸 Captures d'écran
(Si applicable)
```

## 💡 Proposer une Fonctionnalité

### **Template de Feature Request**
```markdown
## 🎯 Problème à Résoudre
Description du problème ou du besoin

## 💡 Solution Proposée
Description de la solution souhaitée

## 🔄 Alternatives Considérées
Autres solutions envisagées

## 📋 Contexte Additionnel
Informations supplémentaires utiles
```

## 🏷️ Conventions de Commit

### **Format**
```
type(scope): description

[body optionnel]

[footer optionnel]
```

### **Types**
- `feat`: nouvelle fonctionnalité
- `fix`: correction de bug
- `docs`: documentation
- `style`: formatage, point-virgules manquants, etc.
- `refactor`: refactoring de code
- `test`: ajout de tests
- `chore`: maintenance

### **Exemples**
```bash
feat(operations): add filter by date range
fix(declarations): resolve CSV export encoding issue
docs(readme): update installation instructions
style(cards): improve responsive design
```

## 🎖️ Reconnaissance

Les contributeurs seront reconnus dans :
- Le fichier CONTRIBUTORS.md
- Les notes de version
- La page "À propos" de l'application

## 📞 Besoin d'Aide ?

- 💬 **Discussions** : Utilisez les GitLab Discussions
- 🐛 **Issues** : Créez une issue pour les bugs
- 📧 **Email** : contact@bridge-app.com
- 📖 **Documentation** : Consultez le README.md

---

**Merci de contribuer à Bridge ! 🙏**

Ensemble, nous construisons un meilleur système de gestion des opérations de change.
