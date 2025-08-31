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

    // TODO: Replace with actual HTTP call to backend API
    // For now, initialize with empty array until backend integration is complete
    this.bureaux = [];
    this.applyFilters();
    this.loading = false;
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
