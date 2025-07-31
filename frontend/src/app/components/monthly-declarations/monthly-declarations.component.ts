import { Component, OnInit, ViewChild } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { DeclarationMensuelle, Operation, BureauChange } from '../../models/operation.model';
import { OperationService } from '../../services/operation.service';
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
  bureauxChange: BureauChange[] = [];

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
    { value: 'VALIDEE', label: 'Validée' },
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

  constructor(private operationService: OperationService) {
    // Générer les options d'années (5 dernières années)
    const currentYear = new Date().getFullYear();
    for (let i = 0; i < 5; i++) {
      this.anneeOptions.push(currentYear - i);
    }
  }

  ngOnInit(): void {
    this.loadBureauxChange();
    this.loadDeclarations();
  }

  loadBureauxChange(): void {
    this.operationService.getBureauxChange().subscribe({
      next: (bureaux) => {
        this.bureauxChange = bureaux;
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors du chargement des bureaux de change';
        console.error('Erreur:', error);
      }
    });
  }

  loadDeclarations(): void {
    this.isLoading = true;
    this.clearMessages();

    // Simuler le chargement des déclarations (à remplacer par un vrai service)
    this.operationService.getDeclarationsMensuelles(this.selectedAnnee).subscribe({
      next: (declarations) => {
        this.declarations = declarations;
        this.applyFilters();
        this.isLoading = false;
      },
      error: (error) => {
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



  ouvrirOperations(declaration: DeclarationMensuelle): void {
    this.selectedDeclaration = declaration;
    this.isLoadingOperations = true;
    this.showOperationsPopup = true;

    // Charger toutes les opérations du mois pour tous les clients
    this.operationService.getOperationsForDeclaration(declaration.mois, declaration.annee).subscribe({
      next: (operations) => {
        this.operationsForDeclaration = operations;
        this.isLoadingOperations = false;
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors du chargement des opérations';
        this.isLoadingOperations = false;
        console.error('Erreur:', error);
      }
    });
  }

  fermerPopupOperations(): void {
    this.showOperationsPopup = false;
    this.selectedDeclaration = null;
    this.operationsForDeclaration = [];
  }

  onOperationToggled(event: { operation: Operation, included: boolean }): void {
    // Gérer l'inclusion/exclusion d'une opération dans la déclaration
    console.log('Operation toggled:', event);
  }

  sauvegarderModifications(): void {
    if (!this.selectedDeclaration) return;

    // Sauvegarder les modifications de la déclaration
    this.operationService.updateDeclarationOperations(this.selectedDeclaration.id, this.operationsForDeclaration).subscribe({
      next: () => {
        this.successMessage = 'Modifications sauvegardées avec succès';
        this.fermerPopupOperations();
        this.loadDeclarations();
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors de la sauvegarde';
        console.error('Erreur:', error);
      }
    });
  }

  declarerOperationsSelectionnees(operations: Operation[]): void {
    if (!this.selectedDeclaration || operations.length === 0) {
      return;
    }

    if (this.bureauxChange.length === 0) {
      this.errorMessage = 'Aucun bureau de change disponible';
      return;
    }

    const bureauId = this.bureauxChange[0].id;
    this.clearMessages();

    // Déclarer les opérations sélectionnées
    this.operationService.declarerOperationsSpecifiques(bureauId, operations).subscribe({
      next: (response) => {
        this.successMessage = `${operations.length} opération(s) déclarée(s) avec succès à la BCT`;

        // Recharger les opérations pour voir les changements de statut
        this.operationService.getOperationsForDeclaration(this.selectedDeclaration!.mois, this.selectedDeclaration!.annee).subscribe({
          next: (updatedOperations) => {
            this.operationsForDeclaration = updatedOperations;
            // Réinitialiser l'état du popup
            if (this.operationsPopupRef) {
              this.operationsPopupRef.resetDeclarationState();
            }
          }
        });

        // Recharger les déclarations
        this.loadDeclarations();
      },
      error: (error) => {
        this.errorMessage = error.error?.message || 'Erreur lors de la déclaration à la BCT';
        console.error('Erreur déclaration:', error);

        // Réinitialiser l'état du popup en cas d'erreur
        if (this.operationsPopupRef) {
          this.operationsPopupRef.resetDeclarationState();
        }
      }
    });
  }

  soumettreDeclaration(declaration: DeclarationMensuelle): void {
    this.operationService.soumettreDeclaration(declaration.id).subscribe({
      next: () => {
        this.successMessage = `Déclaration ${this.getMoisLabel(declaration.mois)} ${declaration.annee} soumise avec succès`;
        this.loadDeclarations();
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors de la soumission';
        console.error('Erreur:', error);
      }
    });
  }

  telechargerDeclaration(declaration: DeclarationMensuelle): void {
    this.operationService.exporterDeclaration(declaration);
    this.successMessage = 'Déclaration téléchargée avec succès';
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
    // Logique d'export des données
    console.log('Export des déclarations mensuelles');
    // TODO: Implémenter l'export CSV/Excel
  }

  reinitialiserFiltres(): void {
    this.selectedAnnee = new Date().getFullYear();
    this.selectedStatut = '';
    this.onFilterChange();
  }
}
