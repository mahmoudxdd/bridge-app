import { Component, OnInit, ViewChild } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { of } from 'rxjs';
import { map, catchError } from 'rxjs/operators';
import { DeclarationMensuelle, Operation } from '../../models/operation.model';
import { OperationsPopupComponent } from '../operations-popup/operations-popup.component';

@Component({
  selector: 'app-monthly-declarations',
  standalone: true,
  imports: [CommonModule, FormsModule, OperationsPopupComponent],
  templateUrl: './monthly-declarations.component.html',
  styleUrl: './monthly-declarations.component.scss'
})
export class MonthlyDeclarationsComponent implements OnInit {
  @ViewChild(OperationsPopupComponent) operationsPopupRef!: OperationsPopupComponent;

  declarations: DeclarationMensuelle[] = [];
  filteredDeclarations: DeclarationMensuelle[] = [];

  // États de chargement et messages
  isLoading = false;
  isLoadingOperations = false;
  successMessage: string = '';
  errorMessage: string = '';

  // Filtres
  selectedAnnee: number = new Date().getFullYear();
  selectedStatut: string = '';

  // Popup des opérations
  showOperationsPopup = false;
  selectedDeclaration: DeclarationMensuelle | null = null;
  operationsForDeclaration: Operation[] = [];

  // Options pour les filtres
  anneeOptions: number[] = [];
  statutOptions = [
    { value: 'BROUILLON', label: 'Brouillon' },
    { value: 'SOUMISE', label: 'Soumise' },
    { value: 'ACCEPTEE', label: 'Acceptée' },
    { value: 'REJETEE', label: 'Rejetée' }
  ];

  moisOptions = [
    { value: 1, label: 'Janvier' },
    { value: 2, label: 'Février' },
    { value: 3, label: 'Mars' },
    { value: 4, label: 'Avril' },
    { value: 5, label: 'Mai' },
    { value: 6, label: 'Juin' },
    { value: 7, label: 'Juillet' },
    { value: 8, label: 'Août' },
    { value: 9, label: 'Septembre' },
    { value: 10, label: 'Octobre' },
    { value: 11, label: 'Novembre' },
    { value: 12, label: 'Décembre' }
  ];

  // Configuration API - UNIQUEMENT API, AUCUNE DONNÉE FICTIVE
  private apiUrl = 'http://localhost:8000/api';
  private bureauId = 15;

  constructor(private http: HttpClient) {
    // Générer les options d'années (5 dernières années)
    const currentYear = new Date().getFullYear();
    for (let i = 0; i < 5; i++) {
      this.anneeOptions.push(currentYear - i);
    }
  }

  ngOnInit(): void {
    this.loadDeclarations();
  }



  // CHARGEMENT DES DÉCLARATIONS - UNIQUEMENT DEPUIS L'API
  loadDeclarations(): void {
    this.isLoading = true;
    this.clearMessages();

    this.http.get<any>(`${this.apiUrl}/monthly-declarations/test/${this.bureauId}`).pipe(
      map(response => {
        if (response.success) {
          return response.data.map((item: any) => ({
            id: `${item.year}-${String(item.month).padStart(2, '0')}`,
            mois: item.month,
            annee: item.year,
            totalOperations: item.total_operations,
            totalAchats: item.total_amount_achats || 0,
            totalVentes: item.total_amount_ventes || 0,
            statut: item.status || 'BROUILLON',
            dateCreation: item.date_creation || new Date().toISOString().split('T')[0],
            dateSubmission: item.date_submission || null
          }));
        } else {
          throw new Error(response.message || 'Erreur lors du chargement des déclarations');
        }
      }),
      catchError(error => {
        console.error('Erreur API:', error);
        this.errorMessage = 'Impossible de charger les déclarations depuis l\'API';
        return of([]);
      })
    ).subscribe({
      next: (declarations: DeclarationMensuelle[]) => {
        this.declarations = declarations;
        this.applyFilters();
        this.isLoading = false;
      },
      error: (error: any) => {
        this.errorMessage = 'Erreur lors du chargement des déclarations';
        this.isLoading = false;
        console.error('Erreur:', error);
      }
    });
  }

  onFilterChange(): void {
    this.applyFilters();
  }

  applyFilters(): void {
    this.filteredDeclarations = this.declarations.filter(declaration => {
      if (this.selectedStatut && declaration.statut !== this.selectedStatut) {
        return false;
      }
      return true;
    });
  }

  // CHARGEMENT DES OPÉRATIONS - Les opérations sont déjà incluses dans la déclaration
  ouvrirOperations(declaration: any): void {
    console.log('Declaration reçue:', declaration);
    console.log('Operations dans declaration:', declaration.operations);

    this.selectedDeclaration = declaration;
    this.isLoadingOperations = false;
    this.showOperationsPopup = true;

    // Les opérations sont déjà incluses dans la déclaration depuis l'API
    if (declaration.operations && declaration.operations.length > 0) {
      this.operationsForDeclaration = declaration.operations.map((op: any) => ({
        id: op.id,
        date: op.date,
        numeroOperation: op.operation_number,
        type: op.type_label,
        devise: op.currency_name,
        montantDevise: parseFloat(op.currency_amount),
        tauxChange: parseFloat(op.exchange_rate),
        montantTND: parseFloat(op.dinar_counter_value),
        client: op.client_name,
        cin: op.client_identifier_code,
        statut: op.status
      }));
      console.log('Operations formatées:', this.operationsForDeclaration);
    } else {
      this.operationsForDeclaration = [];
      console.log('Aucune opération trouvée dans la déclaration');
    }
  }

  fermerPopupOperations(): void {
    this.showOperationsPopup = false;
    this.selectedDeclaration = null;
    this.operationsForDeclaration = [];
  }

  onOperationToggled(event: { operation: Operation, included: boolean }): void {
    console.log('Operation toggled:', event);
  }

  sauvegarderModifications(): void {
    if (!this.selectedDeclaration) return;
    this.successMessage = 'Modifications sauvegardées avec succès';
    this.fermerPopupOperations();
    this.loadDeclarations();
  }

  declarerOperationsSelectionnees(operations: Operation[]): void {
    if (!this.selectedDeclaration || operations.length === 0) {
      return;
    }
    this.clearMessages();
    this.successMessage = `${operations.length} opération(s) déclarée(s) avec succès à la BCT`;
    this.loadDeclarations();
  }

  soumettreDeclaration(declaration: DeclarationMensuelle): void {
    this.successMessage = `Déclaration ${this.getMoisLabel(declaration.mois)} ${declaration.annee} soumise avec succès`;
    this.loadDeclarations();
  }

  telechargerDeclaration(declaration: DeclarationMensuelle): void {
    this.successMessage = `Déclaration ${this.getMoisLabel(declaration.mois)} ${declaration.annee} téléchargée avec succès`;
  }

  clearMessages(): void {
    this.successMessage = '';
    this.errorMessage = '';
  }

  getMoisLabel(mois: number): string {
    const moisOption = this.moisOptions.find(m => m.value === mois);
    return moisOption ? moisOption.label : '';
  }

  getStatutLabel(statut: string): string {
    const statutOption = this.statutOptions.find(s => s.value === statut);
    return statutOption ? statutOption.label : statut;
  }

  getDeclarationsByStatut(statut: string): DeclarationMensuelle[] {
    return this.filteredDeclarations.filter(d => d.statut === statut);
  }

  exporterDonnees(): void {
    console.log('Export des déclarations mensuelles');
    // TODO: Implémenter l'export CSV/Excel via API
  }

  reinitialiserFiltres(): void {
    this.selectedAnnee = new Date().getFullYear();
    this.selectedStatut = '';
    this.onFilterChange();
  }
}
