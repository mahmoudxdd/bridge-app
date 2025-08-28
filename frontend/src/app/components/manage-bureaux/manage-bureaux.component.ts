import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { BureauService } from '../../services/bureau.service';

interface Bureau {
  id: string;
  name: string;
  code: string;
  address: string;
  city: string;
  phone: string;
  email: string;
  licenseNumber: string;
  status: 'ACTIVE' | 'INACTIVE' | 'SUSPENDED';
  createdAt: Date;
  responsibleName?: string;
}

@Component({
  selector: 'app-manage-bureaux',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './manage-bureaux.component.html',
  styleUrls: ['./manage-bureaux.component.scss']
})
export class ManageBureauxComponent implements OnInit {
  bureaux: Bureau[] = [];
  filteredBureaux: Bureau[] = [];
  loading = false;
  error = '';
  success = '';

  // Filtres
  searchTerm = '';
  statusFilter = '';
  cityFilter = '';

  // Pagination
  currentPage = 1;
  itemsPerPage = 10;
  totalItems = 0;

  constructor(
    private bureauService: BureauService,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.loadBureaux();
  }

  loadBureaux(): void {
    this.loading = true;
    this.error = '';

    // Simuler des données pour l'instant
    setTimeout(() => {
      this.bureaux = [
        {
          id: '1',
          name: 'Bureau Central Tunis',
          code: 'BCT001',
          address: '123 Avenue Habib Bourguiba',
          city: 'Tunis',
          phone: '+216 71 123 456',
          email: 'central@bureau.tn',
          licenseNumber: 'LIC001',
          status: 'ACTIVE',
          createdAt: new Date('2024-01-15'),
          responsibleName: 'Ahmed Ben Ali'
        },
        {
          id: '2',
          name: 'Bureau Sfax Centre',
          code: 'BSF002',
          address: '456 Rue de la République',
          city: 'Sfax',
          phone: '+216 74 987 654',
          email: 'sfax@bureau.tn',
          licenseNumber: 'LIC002',
          status: 'ACTIVE',
          createdAt: new Date('2024-02-20'),
          responsibleName: 'Fatma Trabelsi'
        },
        {
          id: '3',
          name: 'Bureau Sousse Marina',
          code: 'BSS003',
          address: '789 Boulevard du 14 Janvier',
          city: 'Sousse',
          phone: '+216 73 456 789',
          email: 'sousse@bureau.tn',
          licenseNumber: 'LIC003',
          status: 'SUSPENDED',
          createdAt: new Date('2024-03-10'),
          responsibleName: 'Mohamed Gharbi'
        }
      ];

      this.applyFilters();
      this.loading = false;
    }, 1000);
  }

  applyFilters(): void {
    this.filteredBureaux = this.bureaux.filter(bureau => {
      const matchesSearch = !this.searchTerm ||
        bureau.name.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
        bureau.code.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
        bureau.city.toLowerCase().includes(this.searchTerm.toLowerCase());

      const matchesStatus = !this.statusFilter || bureau.status === this.statusFilter;
      const matchesCity = !this.cityFilter || bureau.city === this.cityFilter;

      return matchesSearch && matchesStatus && matchesCity;
    });

    this.totalItems = this.filteredBureaux.length;
    this.currentPage = 1;
  }

  get paginatedBureaux(): Bureau[] {
    const startIndex = (this.currentPage - 1) * this.itemsPerPage;
    const endIndex = startIndex + this.itemsPerPage;
    return this.filteredBureaux.slice(startIndex, endIndex);
  }

  get totalPages(): number {
    return Math.ceil(this.totalItems / this.itemsPerPage);
  }

  get uniqueCities(): string[] {
    return [...new Set(this.bureaux.map(b => b.city))].sort();
  }

  changePage(page: number): void {
    if (page >= 1 && page <= this.totalPages) {
      this.currentPage = page;
    }
  }

  getStatusLabel(status: string): string {
    switch (status) {
      case 'ACTIVE': return 'Actif';
      case 'INACTIVE': return 'Inactif';
      case 'SUSPENDED': return 'Suspendu';
      default: return status;
    }
  }

  getStatusClass(status: string): string {
    switch (status) {
      case 'ACTIVE': return 'status-active';
      case 'INACTIVE': return 'status-inactive';
      case 'SUSPENDED': return 'status-suspended';
      default: return '';
    }
  }

  editBureau(bureau: Bureau): void {
    // TODO: Implémenter l'édition
    console.log('Edit bureau:', bureau);
  }

  toggleBureauStatus(bureau: Bureau): void {
    // TODO: Implémenter le changement de statut
    console.log('Toggle status for bureau:', bureau);
  }

  deleteBureau(bureau: Bureau): void {
    if (confirm(`Êtes-vous sûr de vouloir supprimer le bureau "${bureau.name}" ?`)) {
      // TODO: Implémenter la suppression
      console.log('Delete bureau:', bureau);
    }
  }

  navigateToCreateBureau(): void {
    this.router.navigate(['/create-bureau']);
  }

  clearFilters(): void {
    this.searchTerm = '';
    this.statusFilter = '';
    this.cityFilter = '';
    this.applyFilters();
  }

  getActiveBureauxCount(): number {
    return this.bureaux.filter(b => b.status === 'ACTIVE').length;
  }

  getSuspendedBureauxCount(): number {
    return this.bureaux.filter(b => b.status === 'SUSPENDED').length;
  }
}
