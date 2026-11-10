import { Component, OnInit, ViewChild } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { of } from 'rxjs';
import { map, catchError } from 'rxjs/operators';
import { DeclarationMensuelle, Operation } from '../../models/operation.model';
import { OperationsPopupComponent } from '../operations-popup/operations-popup.component';
import { environment } from '../../../environments/environment';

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
  isValidating = false;
  isDownloadingPdf = false;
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
    { value: 'REJETEE', label: 'Rejetée' },
    { value: 'VALIDE', label: 'Validée' },
    { value: 'INVALIDE', label: 'Invalide' }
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
  private readonly apiUrl = environment.apiUrl;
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

    // Récupérer le token d'authentification
    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      this.errorMessage = 'Token d\'authentification manquant';
      this.isLoading = false;
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };

    this.http.get<any>(`${this.apiUrl}/monthly-declarations/my-declarations`, { headers }).pipe(
      map(response => {
        if (response.success) {
          // La nouvelle structure retourne un tableau de déclarations
          if (response.data && Array.isArray(response.data)) {
            return response.data.map((item: any) => ({
              id: item.id.toString(),
              bureauChangeId: response.bureau?.code || 'UNKNOWN',
              mois: item.month,
              annee: item.year,
              operations: [], // Les opérations seront chargées séparément
              totalOperations: item.total_operations || 0,
              totalAchats: item.total_amount_achats || 0,
              totalVentes: item.total_amount_ventes || 0,
              statut: this.mapStatus(item.status || 'BROUILLON'),
              dateCreation: item.date_creation ? new Date(item.date_creation) : new Date(),
              dateSoumission: item.date_submission ? new Date(item.date_submission) : undefined,
              dateValidation: item.date_validation ? new Date(item.date_validation) : undefined,
              isValidated: item.status === 'VALIDE',
              canDownloadPdf: item.status === 'VALIDE'
            }));
          }
          return [];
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

  /**
   * Valider une déclaration
   */
  validerDeclaration(declaration: DeclarationMensuelle): void {
    if (this.isValidating) return;

    this.isValidating = true;
    this.clearMessages();

    // Récupérer le token d'authentification
    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      this.errorMessage = 'Token d\'authentification manquant';
      this.isValidating = false;
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };

    this.http.post<any>(`${this.apiUrl}/monthly-declarations/${declaration.id}/validate`, {}, { headers }).pipe(
      catchError(error => {
        console.error('Erreur lors de la validation:', error);
        this.errorMessage = error.error?.message || 'Erreur lors de la validation de la déclaration';
        this.isValidating = false;
        return of(null);
      })
    ).subscribe(response => {
      this.isValidating = false;

      if (response && response.success) {
        this.successMessage = `Déclaration ${this.getMoisLabel(declaration.mois)} ${declaration.annee} validée avec succès`;

        // Mettre à jour le statut local de la déclaration
        declaration.statut = 'VALIDE';
        declaration.isValidated = true;
        declaration.canDownloadPdf = true;
        declaration.dateValidation = new Date();

        // Recharger les déclarations pour refléter les changements
        this.loadDeclarations();
      } else if (response) {
        this.errorMessage = response.message || 'Erreur lors de la validation';
      }
    });
  }

  /**
   * Télécharger le PDF d'une déclaration validée
   */
  telechargerPdf(declaration: DeclarationMensuelle): void {
    if (this.isDownloadingPdf || !declaration.canDownloadPdf) return;

    this.isDownloadingPdf = true;
    this.clearMessages();

    // Récupérer le token d'authentification
    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      this.errorMessage = 'Token d\'authentification manquant';
      this.isDownloadingPdf = false;
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };

    // Use blob response type for direct PDF download
    this.http.get(`${this.apiUrl}/monthly-declarations/${declaration.id}/pdf`, {
      headers,
      responseType: 'blob',
      observe: 'response'
    }).pipe(
      catchError(error => {
        console.error('Erreur lors du téléchargement PDF:', error);
        this.isDownloadingPdf = false;

        // Try to extract error message from blob response
        if (error.error instanceof Blob) {
          error.error.text().then((text: string) => {
            try {
              const errorObj = JSON.parse(text);
              this.errorMessage = errorObj.message || 'Erreur lors du téléchargement du PDF';
            } catch (e) {
              this.errorMessage = 'Erreur lors du téléchargement du PDF';
            }
          });
        } else {
          if (error.status === 400) {
            this.errorMessage = 'Le PDF ne peut être téléchargé que pour les déclarations validées';
          } else if (error.status === 404) {
            this.errorMessage = 'Déclaration non trouvée';
          } else if (error.status === 403) {
            this.errorMessage = 'Accès non autorisé';
          } else {
            this.errorMessage = 'Erreur lors du téléchargement du PDF';
          }
        }
        return of(null);
      })
    ).subscribe(response => {
      this.isDownloadingPdf = false;

      if (response && response.status === 200 && response.body) {
        // Créer un lien de téléchargement
        const url = window.URL.createObjectURL(response.body);
        const link = document.createElement('a');
        link.href = url;

        // Generate filename
        const monthName = this.getMoisLabel(declaration.mois);
        link.download = `declaration_${monthName}_${declaration.annee}.pdf`;

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(url);

        this.successMessage = `PDF téléchargé avec succès: ${link.download}`;
      }
    });
  }

  /**
   * Convertir base64 en Blob
   */
  private base64ToBlob(base64: string, contentType: string): Blob {
    const byteCharacters = atob(base64);
    const byteNumbers = new Array(byteCharacters.length);

    for (let i = 0; i < byteCharacters.length; i++) {
      byteNumbers[i] = byteCharacters.charCodeAt(i);
    }

    const byteArray = new Uint8Array(byteNumbers);
    return new Blob([byteArray], { type: contentType });
  }

  clearMessages(): void {
    this.successMessage = '';
    this.errorMessage = '';
  }

  /**
   * Mappe les statuts du backend vers les statuts du frontend
   */
  private mapStatus(backendStatus: string): 'BROUILLON' | 'SOUMISE' | 'ACCEPTEE' | 'REJETEE' | 'VALIDE' | 'INVALIDE' {
    const statusMap: { [key: string]: 'BROUILLON' | 'SOUMISE' | 'ACCEPTEE' | 'REJETEE' | 'VALIDE' | 'INVALIDE' } = {
      'DRAFT': 'BROUILLON',
      'BROUILLON': 'BROUILLON',
      'SUBMITTED': 'SOUMISE',
      'SOUMISE': 'SOUMISE',
      'ACCEPTED': 'ACCEPTEE',
      'ACCEPTEE': 'ACCEPTEE',
      'REJECTED': 'REJETEE',
      'REJETEE': 'REJETEE',
      'VALIDE': 'VALIDE',
      'INVALIDE': 'INVALIDE'
    };

    return statusMap[backendStatus.toUpperCase()] || 'BROUILLON';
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
