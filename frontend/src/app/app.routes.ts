import { Routes } from '@angular/router';
import { LoginComponent } from './components/login/login.component';
import { MainLayoutComponent } from './components/layout/main-layout.component';
import { AuthGuard } from './guards/auth.guard';
import { RoleGuard } from './guards/role.guard';

export const routes: Routes = [
  // Route de login (page d'accueil)
  {
    path: 'login',
    component: LoginComponent
  },

  // Routes avec layout principal (protégées)
  {
    path: '',
    component: MainLayoutComponent,
    canActivate: [AuthGuard],
    children: [
      // Dashboard principal (admin seulement)
      {
        path: 'dashboard',
        loadComponent: () => import('./components/dashboard/dashboard.component')
          .then(m => m.DashboardComponent),
        canActivate: [RoleGuard],
        data: { roles: ['ROLE_CENTRAL_BANK_ADMIN'] }
      },

      // Page Banque Centrale
      {
        path: 'central-bank',
        loadComponent: () => import('./components/central-bank-dashboard/central-bank-dashboard.component')
          .then(m => m.CentralBankDashboardComponent)
      },

      // Déclarations Mensuelles
      {
        path: 'monthly-declarations',
        loadComponent: () => import('./components/monthly-declarations/monthly-declarations.component')
          .then(m => m.MonthlyDeclarationsComponent)
      },

      // Déclarations Mensuelles API
      {
        path: 'api-declarations',
        loadComponent: () => import('./components/api-declarations/api-declarations.component')
          .then(m => m.ApiDeclarationsComponent)
      },

      // Page des erreurs de validation
      {
        path: 'validation-errors',
        loadComponent: () => import('./components/validation-errors/validation-errors.component')
          .then(m => m.ValidationErrorsComponent)
      },

      // Page de test de validation de fichiers BCT
      {
        path: 'file-validation-test',
        loadComponent: () => import('./components/file-validation-test/file-validation-test.component')
          .then(m => m.FileValidationTestComponent)
      },

      // Upload de Fichiers
      {
        path: 'file-upload',
        loadComponent: () => import('./components/file-upload/file-upload.component')
          .then(m => m.FileUploadComponent)
      },

      // Validation de Fichiers BCT (nouvelle page sans dashboard)
      {
        path: 'file-validation',
        loadComponent: () => import('./pages/file-validation/file-validation.component')
          .then(m => m.FileValidationComponent)
      },

      // Liste des Opérations
      {
        path: 'operations-list',
        loadComponent: () => import('./components/operations-list/operations-list.component')
          .then(m => m.OperationsListComponent)
      },

      // Création de bureau (admin seulement)
      {
        path: 'create-bureau',
        loadComponent: () => import('./components/create-bureau/create-bureau.component')
          .then(m => m.CreateBureauComponent),
        canActivate: [RoleGuard],
        data: { roles: ['ROLE_CENTRAL_BANK_ADMIN'] }
      },

      // Gestion des Bureaux (admin seulement)
      {
        path: 'manage-bureaux',
        loadComponent: () => import('./components/manage-bureaux/manage-bureaux.component')
          .then(m => m.ManageBureauxComponent),
        canActivate: [RoleGuard],
        data: { roles: ['ROLE_CENTRAL_BANK_ADMIN'] }
      },

      // Gestion des Utilisateurs (admin et bureau admin)
      {
        path: 'users',
        loadComponent: () => import('./components/users/users.component')
          .then(m => m.UsersComponent),
        canActivate: [RoleGuard],
        data: { roles: ['ROLE_CENTRAL_BANK_ADMIN', 'ROLE_BUREAU_ADMIN'] }
      },

      // Redirection par défaut vers central-bank pour les utilisateurs connectés
      {
        path: '',
        redirectTo: '/central-bank',
        pathMatch: 'full'
      }
    ]
  },

  // Page d'accès refusé
  {
    path: 'access-denied',
    loadComponent: () => import('./components/access-denied/access-denied.component')
      .then(m => m.AccessDeniedComponent)
  },

  // Route wildcard pour les pages non trouvées
  {
    path: '**',
    redirectTo: '/login'
  }
];
