import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Operation, BureauChange } from '../../models/operation.model';
import { OperationService } from '../../services/operation.service';

@Component({
  selector: 'app-operations-list',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './operations-list.component.html',
  styleUrls: ['./operations-list.component.scss']
})
export class OperationsListComponent implements OnInit {
  operations: Operation[] = [];
  filteredOperations: Operation[] = [];
  bureauxChange: BureauChange[] = [];
  loading = false;
  error = '';

  // Filtres
  searchTerm = '';
  selectedDevise = '';
  selectedType = '';
  selectedStatut = '';
  selectedBureau = '';
  dateDebut = '';
  dateFin = '';

  // Pagination
  currentPage = 1;
  itemsPerPage = 20;
  totalItems = 0;

  // Options pour les filtres
  deviseOptions = ['EUR', 'USD', 'GBP', 'CHF', 'CAD', 'JPY'];
  typeOptions = [
    { value: 'ACHAT', label: 'Achat' },
    { value: 'VENTE', label: 'Vente' }
  ];
  statutOptions = [
    { value: 'EN_ATTENTE', label: 'En attente' },
    { value: 'VALIDEE', label: 'Validée' },
    { value: 'DECLAREE', label: 'Déclarée' },
    { value: 'REJETEE', label: 'Rejetée' }
  ];

  constructor(private operationService: OperationService) {}

  ngOnInit(): void {
    this.loadBureauxChange();
    this.loadOperations();
  }

  loadBureauxChange(): void {
    this.operationService.getBureauxChange().subscribe({
      next: (bureaux) => {
        this.bureauxChange = bureaux;
      },
      error: (error) => {
        console.error('Erreur lors du chargement des bureaux:', error);
      }
    });
  }

  loadOperations(): void {
    this.loading = true;
    this.error = '';

    this.operationService.getOperations().subscribe({
      next: (operations: Operation[]) => {
        this.operations = operations;
        this.applyFilters();
        this.loading = false;
      },
      error: (error: any) => {
        this.error = 'Erreur lors du chargement des opérations';
        this.loading = false;
        console.error('Erreur:', error);
      }
    });
  }

  applyFilters(): void {
    this.filteredOperations = this.operations.filter(operation => {
      const matchesSearch = !this.searchTerm ||
        operation.numeroOperation.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
        (operation.clientNom?.toLowerCase().includes(this.searchTerm.toLowerCase()) || false) ||
        (operation.clientCIN?.includes(this.searchTerm) || false);

      const matchesDevise = !this.selectedDevise || operation.devise === this.selectedDevise;
      const matchesType = !this.selectedType || operation.type === this.selectedType;
      const matchesStatut = !this.selectedStatut || operation.statut === this.selectedStatut;
      const matchesBureau = !this.selectedBureau || operation.bureauChangeId === this.selectedBureau;

      let matchesDateRange = true;
      if (this.dateDebut && this.dateFin) {
        const operationDate = new Date(operation.date);
        const debut = new Date(this.dateDebut);
        const fin = new Date(this.dateFin);
        matchesDateRange = operationDate >= debut && operationDate <= fin;
      }

      return matchesSearch && matchesDevise && matchesType && matchesStatut && matchesBureau && matchesDateRange;
    });

    this.totalItems = this.filteredOperations.length;
    this.currentPage = 1;
  }

  get paginatedOperations(): Operation[] {
    const startIndex = (this.currentPage - 1) * this.itemsPerPage;
    const endIndex = startIndex + this.itemsPerPage;
    return this.filteredOperations.slice(startIndex, endIndex);
  }

  get totalPages(): number {
    return Math.ceil(this.totalItems / this.itemsPerPage);
  }

  changePage(page: number): void {
    if (page >= 1 && page <= this.totalPages) {
      this.currentPage = page;
    }
  }

  getTypeLabel(type: string): string {
    const typeLabels: { [key: string]: string } = {
      'A0': 'Achat Client',
      'A1': 'Encaissement Banque',
      'A2': 'Encaissement Bureau',
      'V0': 'Vente Client',
      'V1': 'Versement Banque',
      'V2': 'Vente Intermédiaire',
      'V3': 'Vente Bureau'
    };
    return typeLabels[type] || type;
  }

  isAchatOperation(type: string): boolean {
    return ['A0', 'A1', 'A2'].includes(type);
  }

  isVenteOperation(type: string): boolean {
    return ['V0', 'V1', 'V2', 'V3'].includes(type);
  }

  getStatutLabel(statut: string): string {
    const statutObj = this.statutOptions.find(s => s.value === statut);
    return statutObj ? statutObj.label : statut;
  }

  getStatutClass(statut: string): string {
    switch (statut) {
      case 'EN_ATTENTE': return 'status-pending';
      case 'VALIDEE': return 'status-validated';
      case 'DECLAREE': return 'status-declared';
      case 'REJETEE': return 'status-rejected';
      default: return '';
    }
  }

  getBureauName(bureauId: string): string {
    const bureau = this.bureauxChange.find(b => b.id === bureauId);
    return bureau ? bureau.nom : 'Bureau inconnu';
  }

  exportToCSV(): void {
    // TODO: Implémenter l'export CSV
    console.log('Export CSV des opérations filtrées');
  }

  clearFilters(): void {
    this.searchTerm = '';
    this.selectedDevise = '';
    this.selectedType = '';
    this.selectedStatut = '';
    this.selectedBureau = '';
    this.dateDebut = '';
    this.dateFin = '';
    this.applyFilters();
  }

  refreshOperations(): void {
    this.loadOperations();
  }

  viewOperationDetails(operation: Operation): void {
    // TODO: Implémenter la vue détaillée d'une opération
    console.log('Voir détails de l\'opération:', operation);
  }

  editOperation(operation: Operation): void {
    // TODO: Implémenter l'édition d'une opération
    console.log('Éditer l\'opération:', operation);
  }

  deleteOperation(operation: Operation): void {
    if (confirm(`Êtes-vous sûr de vouloir supprimer l'opération ${operation.numeroOperation} ?`)) {
      // TODO: Implémenter la suppression
      console.log('Supprimer l\'opération:', operation);
    }
  }

  getTotalMontantTND(): number {
    return this.filteredOperations.reduce((total, op) => total + op.montantTND, 0);
  }

  getTotalMontantDevise(): number {
    return this.filteredOperations.reduce((total, op) => total + op.montantDevise, 0);
  }

  getOperationsParType(): { [key: string]: number } {
    const stats: { [key: string]: number } = {};
    this.filteredOperations.forEach(op => {
      stats[op.type] = (stats[op.type] || 0) + 1;
    });
    return stats;
  }

  getMathAbs(value: number): number {
    return Math.abs(value);
  }
}
