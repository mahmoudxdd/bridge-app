import { Routes } from '@angular/router';
import { LoginComponent } from './components/login/login.component';
import { DashboardComponent } from './components/dashboard/dashboard.component';
import { AuthGuard } from './guards/auth.guard';
import { RoleGuard } from './guards/role.guard';

export const routes: Routes = [
  // Route de login (page d'accueil)
  {
    path: 'login',
    component: LoginComponent
  },

  // Dashboard principal (protégé) - pour les admins
  {
    path: 'dashboard',
    component: DashboardComponent,
    canActivate: [AuthGuard, RoleGuard],
    data: { roles: ['ROLE_CENTRAL_BANK_ADMIN'] }
  },

  // Page Banque Centrale (protégée) - pour les utilisateurs normaux
  {
    path: 'central-bank',
    loadComponent: () => import('./components/central-bank-dashboard/central-bank-dashboard.component')
      .then(m => m.CentralBankDashboardComponent),
    canActivate: [AuthGuard]
  },

  // Création de bureau (admin seulement)
  {
    path: 'create-bureau',
    loadComponent: () => import('./components/create-bureau/create-bureau.component')
      .then(m => m.CreateBureauComponent),
    canActivate: [AuthGuard, RoleGuard],
    data: { roles: ['ROLE_CENTRAL_BANK_ADMIN'] }
  },

  // Routes administrateur (protégées par rôle) - À implémenter plus tard
  // {
  //   path: 'admin',
  //   canActivate: [AuthGuard, RoleGuard],
  //   data: { roles: ['ROLE_CENTRAL_BANK_ADMIN'] },
  //   children: [
  //     // À implémenter
  //   ]
  // },

  // Page d'accès refusé
  {
    path: 'access-denied',
    loadComponent: () => import('./components/access-denied/access-denied.component')
      .then(m => m.AccessDeniedComponent)
  },

  // Redirection par défaut vers login (page d'accueil)
  {
    path: '',
    redirectTo: '/login',
    pathMatch: 'full'
  },

  // Route wildcard pour les pages non trouvées
  {
    path: '**',
    redirectTo: '/login'
  }
];
