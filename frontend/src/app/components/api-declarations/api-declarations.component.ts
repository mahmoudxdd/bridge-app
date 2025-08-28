import { Component, OnInit } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { catchError, map } from 'rxjs/operators';
import { of } from 'rxjs';

interface BctOperationHeader {
  record_type: string;
  bureau_identifier: string;
  declaration_period: string;
  cash_balance_counter_value: string;
  number_of_entries: string;
}

interface BctOperationDetail {
  record_type: string;
  bureau_identifier: string;
  cashier_id: string;
  operation_date: string;
  currency_amount: string;
  currency_code: string;
  currency_denominations: string;
  exchange_rate: string;
  dinar_counter_value: string;
  operation_type: string;
  authorized_intermediary_for_sale: string | null;
  authorized_intermediary_for_domiciliation: string | null;
  sale_voucher_ia: string | null;
  deposit_voucher_ia: string | null;
  account_withdrawal_voucher: string | null;
  operation_nature_code_av: string | null;
  operation_nature_code_bp: string | null;
  bct_authorization_number: string | null;
  bct_authorization_date: string | null;
  mission_order_number: string | null;
  mission_order_date: string | null;
  client_identifier_type: string;
  client_identifier_code: string;
  client_last_name: string;
  client_first_name: string | null;
  country_of_origin_code: string;
  client_nationality: string;
  purchase_voucher_number: string | null;
  customs_declaration_number: string | null;
  customs_declaration_date: string | null;
  export_authorization_number: string | null;
  initial_sale_voucher: string | null;
  initial_sale_intermediary: string | null;
  initial_purchase_voucher_nr: string | null;
  initial_purchase_intermediary_nr: string | null;
}

interface BctOperation {
  header: BctOperationHeader;
  detail: BctOperationDetail;
  display: {
    id: number;
    date: string;
    numeroOperation: string;
    type: string;
    devise: string;
    montantDevise: number;
    tauxChange: number;
    montantTND: number;
    client: string;
    cin: string;
    statut: string;
  };
}

interface OperationDisplay {
  id: number;
  date: string;
  numeroOperation: string;
  type: string;
  devise: string;
  montantDevise: number;
  tauxChange: number;
  montantTND: number;
  client: string;
  cin: string;
  statut: string;
}

interface ValidationError {
  field?: string;
  message: string;
  code?: string;
}

interface DeclarationMensuelle {
  year: number;
  month: number;
  month_name: string;
  total_operations: number;
  total_achats: number;
  total_ventes: number;
  total_amount_achats: number;
  total_amount_ventes: number;
  status: string;
  date_creation: string;
  date_submission: string | null;
  operations: BctOperation[];
}

@Component({
  selector: 'app-api-declarations',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './api-declarations.component.html',
  styleUrl: './api-declarations.component.scss'
})
export class ApiDeclarationsComponent implements OnInit {
  declarations: DeclarationMensuelle[] = [];
  isLoading = false;
  errorMessage = '';

  // Variables pour le popup des opérations
  showOperationsPopup = false;
  selectedDeclaration: DeclarationMensuelle | null = null;
  operationsForDeclaration: OperationDisplay[] = [];
  isLoadingOperations = false;

  // Statistiques
  totalDeclarations = 0;
  declarationsSubmitted = 0;
  declarationsValidated = 0;
  declarationsRejected = 0;

  // Variables pour la déclaration et validation
  isSubmittingDeclaration = false;
  showValidationErrorPopup = false;
  showSuccessPopup = false;
  validationErrors: ValidationError[] = [];
  validationErrorMessage = '';
  bureauId = '15'; // ID du bureau par défaut

  private apiUrl = 'http://127.0.0.1:8000/api';

  constructor(
    private http: HttpClient,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.chargerDeclarations();
  }

  chargerDeclarations(): void {
    this.loadDeclarations();
  }

  loadDeclarations(): void {
    this.isLoading = true;
    this.errorMessage = '';

    this.http.get<any>(`${this.apiUrl}/monthly-declarations/test/15`).pipe(
      map(response => {
        if (response.success) {
          return response.data;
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
        this.calculateStatistics();
        this.isLoading = false;
      },
      error: (error: any) => {
        this.errorMessage = 'Erreur lors du chargement des déclarations';
        this.isLoading = false;
        console.error('Erreur:', error);
      }
    });
  }

  calculateStatistics(): void {
    this.totalDeclarations = this.declarations.length;
    this.declarationsSubmitted = this.declarations.filter(d => d.status === 'SOUMISE').length;
    this.declarationsValidated = this.declarations.filter(d => d.status === 'VALIDEE').length;
    this.declarationsRejected = this.declarations.filter(d => d.status === 'REJETEE').length;
  }

  ouvrirOperations(declaration: DeclarationMensuelle): void {
    this.selectedDeclaration = declaration;
    this.isLoadingOperations = false;
    this.showOperationsPopup = true;

    // Les opérations sont déjà incluses dans la déclaration depuis l'API au format BCT
    if (declaration.operations && declaration.operations.length > 0) {
      this.operationsForDeclaration = declaration.operations.map((bctOp: BctOperation) => ({
        id: bctOp.display.id,
        date: bctOp.display.date,
        numeroOperation: bctOp.display.numeroOperation,
        type: bctOp.display.type,
        devise: bctOp.display.devise,
        montantDevise: bctOp.display.montantDevise,
        tauxChange: bctOp.display.tauxChange,
        montantTND: bctOp.display.montantTND,
        client: bctOp.display.client,
        cin: bctOp.display.cin,
        statut: bctOp.display.statut
      }));
    } else {
      this.operationsForDeclaration = [];
    }
  }

  fermerPopupOperations(): void {
    this.showOperationsPopup = false;
    this.selectedDeclaration = null;
    this.operationsForDeclaration = [];
  }

  getStatusClass(status: string): string {
    switch (status) {
      case 'BROUILLON': return 'status-draft';
      case 'SOUMISE': return 'status-submitted';
      case 'VALIDEE': return 'status-validated';
      case 'REJETEE': return 'status-rejected';
      default: return 'status-draft';
    }
  }

  getStatusLabel(status: string): string {
    switch (status) {
      case 'BROUILLON': return 'Brouillon';
      case 'SOUMISE': return 'Soumise';
      case 'VALIDEE': return 'Validée';
      case 'REJETEE': return 'Rejetée';
      default: return status;
    }
  }

  formatAmount(amount: number): string {
    return new Intl.NumberFormat('fr-TN', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }).format(amount);
  }

  // Variables pour le popup des détails BCT
  showBctDetailsPopup = false;
  selectedBctOperation: BctOperation | null = null;

  ouvrirDetailsBct(operation: OperationDisplay): void {
    // Trouver l'opération BCT complète correspondante
    if (this.selectedDeclaration && this.selectedDeclaration.operations) {
      const bctOperation = this.selectedDeclaration.operations.find(
        (bctOp: BctOperation) => bctOp.display.id === operation.id
      );

      if (bctOperation) {
        this.selectedBctOperation = bctOperation;
        this.showBctDetailsPopup = true;
      }
    }
  }

  fermerPopupDetailsBct(): void {
    this.showBctDetailsPopup = false;
    this.selectedBctOperation = null;
  }

  exporterFormatBct(): void {
    if (this.selectedDeclaration && this.selectedDeclaration.operations) {
      const bctData = {
        declaration_period: `${String(this.selectedDeclaration.month).padStart(2, '0')}${this.selectedDeclaration.year}`,
        bureau_code: this.selectedDeclaration.operations[0]?.header.bureau_identifier || '',
        operations: this.selectedDeclaration.operations.map(op => ({
          header: op.header,
          detail: op.detail
        }))
      };

      const dataStr = JSON.stringify(bctData, null, 2);
      const dataBlob = new Blob([dataStr], { type: 'application/json' });
      const url = URL.createObjectURL(dataBlob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `declaration_bct_${this.selectedDeclaration.month_name}_${this.selectedDeclaration.year}.json`;
      link.click();
      URL.revokeObjectURL(url);
    }
  }

  declarerMois(): void {
    if (!this.selectedDeclaration) return;

    this.isSubmittingDeclaration = true;
    this.validationErrors = [];
    this.validationErrorMessage = '';

    // Appel API de validation BCT réel
    this.validerDeclarationBCT(this.selectedDeclaration)
      .then((result) => {
        this.isSubmittingDeclaration = false;

        if (result.is_valid) {
          // Succès - mettre à jour le statut et afficher le popup de succès
          this.selectedDeclaration!.status = 'DECLAREE';
          this.showSuccessPopup = true;

          // Recharger les données pour refléter le changement
          this.chargerDeclarations();
        } else {
          // Erreur de validation - afficher les erreurs
          console.log('Validation errors received:', result.errors);
          this.validationErrors = result.errors || [];
          this.validationErrorMessage = 'La déclaration contient des erreurs de validation BCT';
          this.showValidationErrorPopup = true;
        }
      })
      .catch(() => {
        this.isSubmittingDeclaration = false;
        this.validationErrorMessage = 'Erreur de connexion au serveur BCT';
        this.showValidationErrorPopup = true;
      });
  }

  private validerDeclarationBCT(declaration: DeclarationMensuelle): Promise<{
    is_valid: boolean;
    errors?: ValidationError[];
    warnings?: ValidationError[];
    summary?: any;
  }> {
    return new Promise((resolve, reject) => {
      if (!declaration || !declaration.operations) {
        reject(new Error('Déclaration invalide'));
        return;
      }

      // Construire les données au format BCT pour la validation
      const bctData = {
        declaration_period: `${String(declaration.month).padStart(2, '0')}${declaration.year}`,
        bureau_code: this.bureauId.padStart(4, '0'),
        operations: declaration.operations.map(operation => ({
          header: operation.header,
          detail: operation.detail
        }))
      };

      // Appel à l'API de validation BCT
      this.http.post<any>(`${this.apiUrl}/bct/test-validate`, bctData)
        .pipe(
          catchError(error => {
            console.error('Erreur validation BCT:', error);
            return of({
              is_valid: false,
              errors: [{
                field: 'system',
                message: 'Erreur de communication avec le serveur BCT',
                code: 'SYSTEM_ERROR'
              }]
            });
          })
        )
        .subscribe({
          next: (response) => resolve(response),
          error: (error) => reject(error)
        });
    });
  }

  fermerPopupErreurValidation(): void {
    this.showValidationErrorPopup = false;
    this.validationErrors = [];
    this.validationErrorMessage = '';
  }

  fermerPopupSucces(): void {
    this.showSuccessPopup = false;
  }

  ouvrirPageErreurs(): void {
    // Fermer le popup d'erreur
    this.fermerPopupErreurValidation();

    // Préparer les données d'erreur
    const errorDetails = {
      declaration: {
        period: `${this.selectedDeclaration?.month_name} ${this.selectedDeclaration?.year}`,
        bureau: this.bureauId,
        total_operations: this.selectedDeclaration?.total_operations
      },
      errors: this.validationErrors,
      timestamp: new Date().toISOString()
    };

    console.log('Navigating to validation errors page with data:', errorDetails);
    console.log('Validation errors count:', this.validationErrors.length);

    // Naviguer vers la page des erreurs avec les données
    this.router.navigate(['/validation-errors'], {
      queryParams: {
        data: encodeURIComponent(JSON.stringify(errorDetails))
      }
    });
  }
}
