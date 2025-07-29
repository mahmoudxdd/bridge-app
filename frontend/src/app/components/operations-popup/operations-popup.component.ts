import { Component, Input, Output, EventEmitter, OnInit, OnChanges, SimpleChanges } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { DeclarationMensuelle, Operation } from '../../models/operation.model';

// Interface pour les opérations étendues avec les propriétés de sélection
interface ExtendedOperation extends Operation {
  selected?: boolean;
}

@Component({
  selector: 'app-operations-popup',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './operations-popup.component.html',
  styleUrl: './operations-popup.component.scss'
})
export class OperationsPopupComponent implements OnInit, OnChanges {
  @Input() declaration: DeclarationMensuelle | null = null;
  @Input() operations: Operation[] = [];
  @Input() isLoading = false;

  @Output() close = new EventEmitter<void>();
  @Output() operationToggled = new EventEmitter<{ operation: Operation, included: boolean }>();
  @Output() saveChanges = new EventEmitter<void>();
  @Output() declarerOperations = new EventEmitter<Operation[]>();

  // Opérations étendues avec propriétés de sélection
  extendedOperations: ExtendedOperation[] = [];
  filteredOperations: ExtendedOperation[] = [];

  // Filtres
  filterDevise: string = '';
  filterType: string = '';
  filterStatut: string = '';

  // Options pour les filtres
  deviseOptions = ['EUR', 'USD', 'GBP', 'CHF'];

  // État de la déclaration
  isDeclaringOperations = false;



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

  statutOptions = [
    { value: 'BROUILLON', label: 'Brouillon' },
    { value: 'SOUMISE', label: 'Soumise' },
    { value: 'VALIDEE', label: 'Validée' },
    { value: 'REJETEE', label: 'Rejetée' }
  ];

  ngOnInit(): void {
    this.initializeOperations();
  }

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['operations']) {
      this.initializeOperations();
    }
  }

  initializeOperations(): void {
    this.extendedOperations = this.operations.map(op => ({
      ...op,
      selected: false
    }));
    this.applyFilters();
  }

  applyFilters(): void {
    this.filteredOperations = this.extendedOperations.filter(operation => {
      if (this.filterDevise && operation.devise !== this.filterDevise) {
        return false;
      }
      if (this.filterType && operation.type !== this.filterType) {
        return false;
      }
      if (this.filterStatut && operation.statut !== this.filterStatut) {
        return false;
      }
      return true;
    });
  }

  onOverlayClick(event: Event): void {
    // Fermer le popup si on clique sur l'overlay
    this.close.emit();
  }

  toggleOperationSelection(operation: ExtendedOperation): void {
    operation.selected = !operation.selected;
  }

  selectAllVisible(): void {
    this.filteredOperations.forEach(op => {
      op.selected = true;
    });
  }

  deselectAll(): void {
    this.extendedOperations.forEach(op => {
      op.selected = false;
    });
  }

  declarerOperationsSelectionnees(): void {
    const selectedOperations = this.extendedOperations.filter(op => op.selected);

    if (selectedOperations.length === 0) {
      return;
    }

    this.isDeclaringOperations = true;

    // Émettre l'événement avec les opérations sélectionnées
    this.declarerOperations.emit(selectedOperations);
  }

  // Méthode pour réinitialiser l'état de déclaration (appelée depuis le parent)
  resetDeclarationState(): void {
    this.isDeclaringOperations = false;
    this.deselectAll();
  }

  toggleAllVisible(event: Event): void {
    const target = event.target as HTMLInputElement;
    const checked = target.checked;

    this.filteredOperations.forEach(op => {
      op.selected = checked;
    });
  }

  areAllVisibleSelected(): boolean {
    return this.filteredOperations.length > 0 &&
           this.filteredOperations.every(op => op.selected);
  }

  areSomeVisibleSelected(): boolean {
    return this.filteredOperations.some(op => op.selected) &&
           !this.areAllVisibleSelected();
  }

  getSelectedOperationsCount(): number {
    return this.extendedOperations.filter(op => op.selected).length;
  }



  getOperationRowClass(operation: ExtendedOperation): string {
    let classes = [];

    if (operation.selected) {
      classes.push('selected');
    }

    classes.push('status-' + operation.statut.toLowerCase());

    return classes.join(' ');
  }

  trackByOperationId(index: number, operation: ExtendedOperation): string {
    return operation.id;
  }

  getMoisLabel(mois: number | undefined): string {
    if (!mois) return '';
    const moisOption = this.moisOptions.find(m => m.value === mois);
    return moisOption ? moisOption.label : '';
  }

  getStatutLabel(statut: string | undefined): string {
    if (!statut) return '';
    const statutOption = this.statutOptions.find(s => s.value === statut);
    return statutOption ? statutOption.label : statut;
  }
}
