import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FileUploadComponent } from './components/file-upload/file-upload.component';
import { MonthlyDeclarationsComponent } from './components/monthly-declarations/monthly-declarations.component';
import { CentralBankDashboardComponent } from './components/central-bank-dashboard/central-bank-dashboard.component';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, FileUploadComponent, MonthlyDeclarationsComponent, CentralBankDashboardComponent],
  templateUrl: './app.component.html',
  styleUrl: './app.component.scss'
})
export class AppComponent {
  title = 'Bridge - Gestion des Opérations de Change';
  activeTab = 'declarations'; // 'declarations', 'files' ou 'central-bank'
  sidebarCollapsed = false;

  setActiveTab(tab: string): void {
    this.activeTab = tab;
  }

  toggleSidebar(): void {
    this.sidebarCollapsed = !this.sidebarCollapsed;
  }
}
