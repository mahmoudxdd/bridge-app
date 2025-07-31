import { Routes } from '@angular/router';
import { CentralBankDashboardComponent } from './components/central-bank-dashboard/central-bank-dashboard.component';

export const routes: Routes = [
  { path: 'central-bank', component: CentralBankDashboardComponent },
  { path: '', redirectTo: '/central-bank', pathMatch: 'full' }
];
