import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { MonthlyDeclarationsService } from '../../services/monthly-declarations.service';
import { AuthService, User } from '../../services/auth.service';
import { catchError, of } from 'rxjs';
import { environment } from '../../../environments/environment';

// Interfaces for monthly declarations
interface MyDeclarationsResponse {
  success: boolean;
  data: MonthlyDeclarationData[];
  bureau: BureauInfo;
  total_declarations: number;
  message?: string;
}

interface MonthlyDeclarationData {
  id: number;
  declaration_period: string;
  month: number;
  year: number;
  month_name: string;
  status: string;
  total_operations: number;
  total_achats: number;
  total_ventes: number;
  total_amount_achats: number;
  total_amount_ventes: number;
  date_creation: string;
  date_submission?: string;
  date_validation?: string;
  operations_count: number;
}

interface BureauInfo {
  id: number;
  code: string;
  name: string;
  license_number?: string;
  city?: string;
}

interface DeclarationOperationsResponse {
  success: boolean;
  data: {
    declaration: any;
    operations: OperationData[];
  };
  total_operations: number;
  message?: string;
}

interface OperationData {
  id: number;
  operation_type: string;
  operation_date: string;
  currency_code: string;
  currency_amount: number;
  exchange_rate?: number;
  dinar_counter_value: number;
  client_first_name?: string;
  client_last_name?: string;
  client_identifier_code?: string;
  cashier_id?: string;
  currency_denominations?: string;
  purchase_voucher_number?: string;
  sale_voucher_ia?: string;
  operation_nature_code_av?: string;
  created_at: string;
}





@Component({
  selector: 'app-api-declarations',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './api-declarations.component.html',
  styleUrls: ['./api-declarations.component.scss']
})
export class ApiDeclarationsComponent implements OnInit {
  // User and authentication
  currentUser: User | null = null;

  // Data properties
  monthlyDeclarations: MonthlyDeclarationData[] = [];
  bureauInfo: BureauInfo | null = null;
  declarationOperations: OperationData[] = [];

  // UI state
  isLoading = false;
  errorMessage = '';
  isLoadingOperations = false;
  operationsError = '';

  // Modal state
  showOperationsModal = false;
  selectedDeclaration: MonthlyDeclarationData | null = null;

  // BCT Declaration state
  isDeclaringToBCT = false;
  showSuccessModal = false;
  showErrorModal = false;
  validationSuccessDetails: any = null;
  validationErrorSummary: any = null;
  validationErrorData: any = null;

  // Sorting
  sortField = 'year';
  sortDirection: 'asc' | 'desc' = 'desc';



  // New operation form
  newOperation: any = {
    operation_type: '',
    operation_date: '',
    currency_code: '',
    exchange_rate: 0,
    currency_amount: 0,
    dinar_counter_value: 0,
    client_identifier_type: '',
    client_identifier_code: '',
    client_last_name: '',
    client_first_name: ''
  };
  isCreatingOperation = false;

  // Additional properties for template
  declarations: any[] = [];
  totalDeclarations = 0;
  declarationsSubmitted = 0;
  declarationsValidated = 0;
  declarationsRejected = 0;
  selectedDevise = '';
  selectedType = '';
  selectedStatut = '';
  filteredOperations: any[] = [];
  operationsForDeclaration: any[] = [];
  showExportDropdown = false;
  isSubmittingDeclaration = false;
  isDownloadingPDF = false;



  constructor(
    private monthlyDeclarationsService: MonthlyDeclarationsService,
    private authService: AuthService,
    private router: Router,
    private http: HttpClient
  ) {}

  ngOnInit(): void {
    this.currentUser = this.authService.currentUserValue;
    if (this.currentUser) {
      this.loadMyDeclarations();
    }
  }

  /**
   * Load monthly declarations for the current user's bureau
   */
  loadMyDeclarations(): void {
    this.isLoading = true;
    this.errorMessage = '';

    // Check if user is authenticated
    if (!this.authService.isAuthenticated) {
      this.errorMessage = 'Vous devez être connecté pour accéder à cette page';
      this.isLoading = false;
      // Redirect to login
      this.router.navigate(['/login'], { queryParams: { returnUrl: '/api-declarations' } });
      return;
    }

    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      this.errorMessage = 'Token d\'authentification manquant. Veuillez vous reconnecter.';
      this.isLoading = false;
      // Redirect to login
      this.router.navigate(['/login'], { queryParams: { returnUrl: '/api-declarations' } });
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };

    this.http.get<MyDeclarationsResponse>(`${environment.apiUrl}/monthly-declarations/my-declarations`, { headers }).subscribe({
      next: (response) => {
        if (response.success) {
          this.monthlyDeclarations = response.data;
          this.bureauInfo = response.bureau;
          console.log('Monthly declarations loaded:', this.monthlyDeclarations);
        } else {
          this.errorMessage = response.message || 'Erreur lors du chargement des déclarations';
        }
        this.isLoading = false;
      },
      error: (error) => {
        console.error('Error loading monthly declarations:', error);
        if (error.status === 401) {
          this.errorMessage = 'Session expirée. Veuillez vous reconnecter.';
          this.router.navigate(['/login'], { queryParams: { returnUrl: '/api-declarations' } });
        } else {
          this.errorMessage = error.error?.message || 'Erreur lors du chargement des déclarations mensuelles';
        }
        this.isLoading = false;
      }
    });
  }

  /**
   * Open operations modal for a declaration
   */
  openOperationsModal(declaration: MonthlyDeclarationData): void {
    this.selectedDeclaration = declaration;
    this.showOperationsModal = true;
    this.loadDeclarationOperations(declaration.id);
  }

  /**
   * Close operations modal
   */
  closeOperationsModal(): void {
    this.showOperationsModal = false;
    this.selectedDeclaration = null;
    this.declarationOperations = [];
    this.operationsError = '';
  }

  /**
   * Load operations for a specific declaration
   */
  loadDeclarationOperations(declarationId: number): void {
    this.isLoadingOperations = true;
    this.operationsError = '';

    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      this.operationsError = 'Token d\'authentification manquant. Veuillez vous reconnecter.';
      this.isLoadingOperations = false;
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };

    this.http.get<DeclarationOperationsResponse>(`${environment.apiUrl}/monthly-declarations/my-declarations/${declarationId}/operations`, { headers }).subscribe({
      next: (response) => {
        if (response.success) {
          this.declarationOperations = response.data.operations;
          console.log('Operations loaded:', this.declarationOperations);
        } else {
          this.operationsError = response.message || 'Erreur lors du chargement des opérations';
        }
        this.isLoadingOperations = false;
      },
      error: (error) => {
        console.error('Error loading operations:', error);
        if (error.status === 401) {
          this.operationsError = 'Session expirée. Veuillez vous reconnecter.';
          this.router.navigate(['/login'], { queryParams: { returnUrl: '/api-declarations' } });
        } else {
          this.operationsError = error.error?.message || 'Erreur lors du chargement des opérations';
        }
        this.isLoadingOperations = false;
      }
    });
  }

  /**
   * Sort declarations by field
   */
  sortBy(field: string): void {
    if (this.sortField === field) {
      this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
      this.sortField = field;
      this.sortDirection = 'asc';
    }
  }

  /**
   * Get sorted declarations
   */
  getSortedDeclarations(): MonthlyDeclarationData[] {
    return [...this.monthlyDeclarations].sort((a, b) => {
      let aValue: any = a[this.sortField as keyof MonthlyDeclarationData];
      let bValue: any = b[this.sortField as keyof MonthlyDeclarationData];

      // Handle date fields
      if (this.sortField === 'date_creation' || this.sortField === 'date_submission') {
        aValue = new Date(aValue || 0).getTime();
        bValue = new Date(bValue || 0).getTime();
      }

      // Handle numeric fields
      if (typeof aValue === 'number' && typeof bValue === 'number') {
        return this.sortDirection === 'asc' ? aValue - bValue : bValue - aValue;
      }

      // Handle string fields
      const aStr = String(aValue || '').toLowerCase();
      const bStr = String(bValue || '').toLowerCase();

      if (this.sortDirection === 'asc') {
        return aStr.localeCompare(bStr);
      } else {
        return bStr.localeCompare(aStr);
      }
    });
  }

  /**
   * Get total operations count
   */
  getTotalOperations(): number {
    return this.monthlyDeclarations.reduce((total, declaration) => total + (declaration.total_operations || 0), 0);
  }

  /**
   * Get total achats count
   */
  getTotalAchats(): number {
    return this.monthlyDeclarations.reduce((total, declaration) => total + (declaration.total_achats || 0), 0);
  }

  /**
   * Get total ventes count
   */
  getTotalVentes(): number {
    return this.monthlyDeclarations.reduce((total, declaration) => total + (declaration.total_ventes || 0), 0);
  }

  /**
   * Get total amount
   */
  getTotalAmount(): number {
    return this.monthlyDeclarations.reduce((total, declaration) =>
      total + (declaration.total_amount_achats || 0) + (declaration.total_amount_ventes || 0), 0);
  }

  /**
   * Get status label in French
   */
  getStatusLabel(status: string): string {
    const statusLabels: { [key: string]: string } = {
      'BROUILLON': 'Brouillon',
      'SOUMISE': 'Soumise',
      'VALIDEE': 'Validée',
      'REJETEE': 'Rejetée',
      'VALIDE': 'Valide',
      'INVALIDE': 'Invalide'
    };
    return statusLabels[status] || status;
  }

  /**
   * Check if declaration is in a final state (cannot be modified)
   */
  isDeclarationFinal(status?: string): boolean {
    return status === 'VALIDE';
  }

  /**
   * Get the appropriate button text based on declaration status
   */
  getDeclarationButtonText(): string {
    if (this.isDeclaringToBCT) {
      return 'Déclaration en cours...';
    }

    if (this.isDeclarationFinal(this.selectedDeclaration?.status)) {
      return 'Déclaré avec succès';
    }

    return 'Déclarer';
  }

  /**
   * Get operation type label
   */
  getOperationTypeLabel(operationType: string): string {
    const typeLabels: { [key: string]: string } = {
      'A0': 'Achat direct',
      'A1': 'Achat retrait compte',
      'A2': 'Achat autre bureau',
      'V0': 'Vente directe',
      'V1': 'Vente versement compte',
      'V2': 'Vente intermédiaire',
      'V3': 'Vente autre bureau'
    };
    return typeLabels[operationType] || operationType;
  }

  /**
   * Get currency name
   */
  getCurrencyName(currencyCode: string): string {
    const currencies: { [key: string]: string } = {
      '978': 'Euro',
      '840': 'Dollar US',
      '826': 'Livre Sterling',
      '756': 'Franc Suisse',
      '392': 'Yen Japonais',
      '124': 'Dollar Canadien'
    };
    return currencies[currencyCode] || currencyCode;
  }

  /**
   * Get currency symbol
   */
  getCurrencySymbol(currencyCode: string): string {
    const symbols: { [key: string]: string } = {
      '978': 'EUR',
      '840': 'USD',
      '826': 'GBP',
      '756': 'CHF',
      '392': 'JPY',
      '124': 'CAD'
    };
    return symbols[currencyCode] || currencyCode;
  }

  /**
   * Format amount with thousand separators
   */
  formatAmount(amount: number | string): string {
    const num = typeof amount === 'string' ? parseFloat(amount) : amount;
    if (isNaN(num)) return '0';
    return new Intl.NumberFormat('fr-FR', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 3
    }).format(num);
  }

  /**
   * Format date
   */
  formatDate(dateString: string): string {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  }





  /**
   * Get declaration status CSS class
   */
  getDeclarationStatusClass(status: string): string {
    switch (status) {
      case 'VALIDEE': return 'status-validee';
      case 'SOUMISE': return 'status-soumise';
      case 'REJETEE': return 'status-rejetee';
      case 'BROUILLON': return 'status-brouillon';
      default: return 'status-unknown';
    }
  }

  /**
   * Get declaration status label
   */
  getDeclarationStatusLabel(status: string): string {
    switch (status) {
      case 'VALIDEE': return 'Validée';
      case 'SOUMISE': return 'Soumise';
      case 'REJETEE': return 'Rejetée';
      case 'BROUILLON': return 'Brouillon';
      default: return 'Inconnu';
    }
  }

  /**
   * Get bureau name from declaration
   */
  getBureauName(declaration: any): string {
    return declaration.bureau?.name || 'N/A';
  }

  /**
   * Get bureau code from declaration
   */
  getBureauCode(declaration: any): string {
    return declaration.bureau?.code || 'N/A';
  }





  /**
   * Get operation type label for BCT operations
   */
  getBctOperationTypeLabel(operationType: string): string {
    const labels: { [key: string]: string } = {
      'A0': 'Achat direct client',
      'A1': 'Achat retrait compte bancaire',
      'A2': 'Achat auprès autre bureau',
      'V0': 'Vente directe client',
      'V1': 'Vente versement compte bancaire',
      'V2': 'Vente via autre intermédiaire agréé',
      'V3': 'Vente au profit autre bureau'
    };
    return labels[operationType] || operationType;
  }



  /**
   * Format BCT date for display
   */
  formatBctDate(dateString: string): string {
    // BCT format: "15/07/2024 14:30:52"
    try {
      const [datePart, timePart] = dateString.split(' ');
      const [day, month, year] = datePart.split('/');
      return `${day}/${month}/${year} ${timePart}`;
    } catch (error) {
      return dateString;
    }
  }

  /**
   * Check if operation requires client information
   */
  requiresClientInfo(operationType: string): boolean {
    return ['A0', 'V0'].includes(operationType);
  }





  /**
   * Get month options for filter
   */
  getMonthOptions(): Array<{value: string, label: string}> {
    return [
      { value: '', label: 'Tous les mois' },
      { value: '1', label: 'Janvier' },
      { value: '2', label: 'Février' },
      { value: '3', label: 'Mars' },
      { value: '4', label: 'Avril' },
      { value: '5', label: 'Mai' },
      { value: '6', label: 'Juin' },
      { value: '7', label: 'Juillet' },
      { value: '8', label: 'Août' },
      { value: '9', label: 'Septembre' },
      { value: '10', label: 'Octobre' },
      { value: '11', label: 'Novembre' },
      { value: '12', label: 'Décembre' }
    ];
  }

  /**
   * Get year options for filter
   */
  getYearOptions(): Array<{value: string, label: string}> {
    const currentYear = new Date().getFullYear();
    const years = [];
    for (let year = currentYear; year >= currentYear - 5; year--) {
      years.push({ value: year.toString(), label: year.toString() });
    }
    return years;
  }

  /**
   * Get currency options for filter
   */
  getCurrencyOptions(): Array<{value: string, label: string}> {
    return [
      { value: '', label: 'Toutes les devises' },
      { value: '978', label: 'EUR - Euro' },
      { value: '840', label: 'USD - Dollar US' },
      { value: '826', label: 'GBP - Livre Sterling' },
      { value: '756', label: 'CHF - Franc Suisse' },
      { value: '392', label: 'JPY - Yen Japonais' }
    ];
  }

  /**
   * Get operation type options for filter
   */
  getOperationTypeOptions(): Array<{value: string, label: string}> {
    return [
      { value: '', label: 'Tous les types' },
      { value: 'A0', label: 'Achat direct' },
      { value: 'A1', label: 'Achat banque' },
      { value: 'A2', label: 'Achat bureau' },
      { value: 'V0', label: 'Vente directe' },
      { value: 'V1', label: 'Vente banque' },
      { value: 'V2', label: 'Vente intermédiaire' },
      { value: 'V3', label: 'Vente bureau' }
    ];
  }



  /**
   * Get CSS class for operation type
   */
  getTypeClass(typeLabel: string): string {
    if (typeLabel.includes('Achat')) {
      return 'type-achat';
    } else if (typeLabel.includes('Vente')) {
      return 'type-vente';
    }
    return 'type-default';
  }

  /**
   * Get CSS class for operation status
   */
  getStatusClass(status: string): string {
    switch (status) {
      case 'VALIDEE': return 'status-validated';
      case 'EN_ATTENTE': return 'status-pending';
      case 'REJETEE': return 'status-rejected';
      case 'DECLAREE': return 'status-declared';
      default: return 'status-default';
    }
  }



  /**
   * Navigate to operation details
   */
  viewOperationDetails(operation: any): void {
    // For now, just log the operation details
    console.log('Operation details:', operation);
    // TODO: Implement operation details modal or navigation
  }

  /**
   * Update declaration status after BCT validation
   */
  updateDeclarationStatus(declarationId: number, status: 'ACCEPTEE' | 'REJETEE' | 'VALIDE' | 'INVALIDE', validationResult: any): void {
    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      console.error('No authentication token found');
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };
    const updateData = {
      status: status,
      bct_validation_result: validationResult,
      bct_validation_message: status === 'VALIDE' ? 'Déclaration acceptée par la BCT' : 'Déclaration rejetée par la BCT'
    };

    this.http.put(`${environment.apiUrl}/monthly-declarations/${declarationId}/status`, updateData, { headers })
      .subscribe({
        next: (response) => {
          console.log('Declaration status updated:', response);
          // Update local declaration status immediately
          if (this.selectedDeclaration) {
            this.selectedDeclaration.status = status;
          }

          // Update the declaration in the list as well
          const declarationIndex = this.monthlyDeclarations.findIndex(d => d.id === declarationId);
          if (declarationIndex !== -1) {
            this.monthlyDeclarations[declarationIndex].status = status;
          }

          // No need to reload all declarations, just update the UI state
          this.updateUIAfterStatusChange(status);
        },
        error: (error) => {
          console.error('Error updating declaration status:', error);
        }
      });
  }

  /**
   * Update UI state after status change
   */
  private updateUIAfterStatusChange(newStatus: string): void {
    // Force change detection to update button states
    this.isDeclaringToBCT = false;

    // If status is VALIDE, we can show success state
    if (newStatus === 'VALIDE') {
      // The PDF download button will automatically appear due to *ngIf condition
      console.log('Declaration validated successfully - PDF download now available');
    }
  }

  /**
   * Check if declaration can be submitted before declaring
   */
  private checkCanSubmitDeclaration(declarationId: number): Promise<{canSubmit: boolean, message?: string}> {
    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      return Promise.resolve({canSubmit: false, message: 'Token d\'authentification manquant'});
    }

    const headers = { 'Authorization': `Bearer ${token}` };

    return this.http.get<any>(`${environment.apiUrl}/monthly-declarations/${declarationId}/can-submit`, { headers })
      .toPromise()
      .then(response => {
        if (response && response.success) {
          return {
            canSubmit: response.can_submit,
            message: response.message
          };
        }
        return {canSubmit: false, message: 'Erreur lors de la vérification'};
      })
      .catch(error => {
        console.error('Error checking submission status:', error);
        return {canSubmit: false, message: 'Erreur lors de la vérification du statut'};
      });
  }

  /**
   * Declare monthly declaration to BCT
   */
  declareToBC(): void {
    if (!this.selectedDeclaration) {
      console.error('No declaration selected');
      return;
    }

    // First check if declaration can be submitted
    this.checkCanSubmitDeclaration(this.selectedDeclaration.id).then(result => {
      if (!result.canSubmit) {
        alert(result.message || 'Cette déclaration ne peut pas être soumise.');
        return;
      }

      this.isDeclaringToBCT = true;

      // Format the declaration data for BCT validation
      const bctData = this.formatDeclarationForBCT(this.selectedDeclaration!, this.declarationOperations);

    // Call BCT validation API (same as file validation test)
    this.http.post<any>(`${environment.apiUrl}/bct/test-simple`, bctData)
      .pipe(
        catchError(error => {
          console.error('BCT validation error:', error);
          this.isDeclaringToBCT = false;

          // Handle 422 validation errors
          if (error.status === 422 && error.error) {
            const validationResult = error.error;
            // Clean error messages
            if (validationResult.errors) {
              validationResult.errors = validationResult.errors.map((err: any) => ({
                ...err,
                message: this.cleanErrorMessage(err.message),
                suggested_fix: err.suggested_fix ? this.cleanErrorMessage(err.suggested_fix) : undefined
              }));
            }
            return of(validationResult);
          }

          // System error
          return of({
            is_valid: false,
            errors: [{
              field: 'system',
              message: 'Erreur de communication avec le serveur BCT',
              code: 'SYSTEM_ERROR',
              severity: 'error'
            }],
            warnings: [],
            summary: {
              total_errors: 1,
              total_operations: 0,
              total_warnings: 0,
              bureau_code: '',
              declaration_period: '',
              is_complete: false
            }
          });
        })
      )
      .subscribe({
        next: (result) => {
          this.isDeclaringToBCT = false;

          // Handle successful validation response
          if (result.success && result.validation_result) {
            const validation = result.validation_result;

            if (validation.is_valid) {
              // Update status to VALIDE and show success modal
              this.updateDeclarationStatus(this.selectedDeclaration!.id, 'VALIDE', validation);
              this.validationSuccessDetails = {
                period: this.selectedDeclaration?.declaration_period,
                bureau: this.bureauInfo?.name || 'Bureau inconnu',
                operations_count: result.data?.operations_count || this.declarationOperations.length,
                timestamp: new Date().toISOString()
              };
              this.showSuccessModal = true;
            } else {
              // Update status to INVALIDE and show error modal
              this.updateDeclarationStatus(this.selectedDeclaration!.id, 'INVALIDE', validation);
              this.handleValidationErrors(validation, result.data);
            }
          } else if (result.is_valid === true) {
            // Direct success result from new backend format
            this.updateDeclarationStatus(this.selectedDeclaration!.id, 'VALIDE', result);
            this.validationSuccessDetails = {
              period: this.selectedDeclaration?.declaration_period,
              bureau: this.bureauInfo?.name || 'Bureau inconnu',
              operations_count: this.declarationOperations.length,
              timestamp: new Date().toISOString()
            };
            this.showSuccessModal = true;
          } else if (result.is_valid === false || !result.is_valid) {
            // Direct validation result (error case) - update status to INVALIDE
            this.updateDeclarationStatus(this.selectedDeclaration!.id, 'INVALIDE', result);
            this.handleValidationErrors(result, {
              declaration_period: this.selectedDeclaration?.declaration_period,
              bureau_code: this.bureauInfo?.code || 'UNKNOWN',
              operations_count: this.declarationOperations.length
            });
          } else {
            // Unexpected response format
            this.validationErrorSummary = {
              errors_count: 1,
              warnings_count: 0
            };
            this.showErrorModal = true;
          }
        },
        error: (error) => {
          this.isDeclaringToBCT = false;
          console.error('Unexpected error:', error);
          this.validationErrorSummary = {
            errors_count: 1,
            warnings_count: 0
          };
          this.showErrorModal = true;
        }
      });
    });
  }

  /**
   * Format declaration data for BCT validation API
   */
  private formatDeclarationForBCT(declaration: MonthlyDeclarationData, operations: any[]): any {
    return {
      declaration_period: declaration.declaration_period,
      bureau_code: this.bureauInfo?.code || 'UNKNOWN',
      operations: operations.map((op) => ({
        detail: {
          operation_type: op.operation_type ,
          currency_code: op.currency_code ,
          currency_amount: parseFloat(op.currency_amount || op.amount || 0).toFixed(3), // BCT expects currency_amount with 3 decimals
          exchange_rate: parseFloat(op.exchange_rate || 1).toFixed(8), // BCT expects 8 decimal precision
          amount_tnd: parseFloat(op.dinar_counter_value || op.amount_tnd || 0).toFixed(3),
          operation_date: op.operation_date || new Date().toISOString(),
          client_last_name: op.client_last_name || '', // BCT expects client_last_name
          client_first_name: op.client_first_name || '', // BCT expects client_first_name
          client_id: op.client_identifier_code || op.client_id || '',
          cashier_id: op.cashier_id
        }
      }))
    };
  }

  /**
   * Handle validation errors
   */
  private handleValidationErrors(validation: any, data: any): void {
    this.validationErrorSummary = {
      errors_count: validation.errors?.length || 0,
      warnings_count: validation.warnings?.length || 0
    };

    // Prepare error data for validation errors page
    this.validationErrorData = {
      declaration: {
        period: data.declaration_period || this.selectedDeclaration?.declaration_period || 'Période inconnue',
        bureau: this.bureauInfo?.name || 'Bureau inconnu',
        total_operations: data.operations_count || this.declarationOperations.length
      },
      errors: validation.errors || [],
      warnings: validation.warnings || [],
      timestamp: new Date().toISOString()
    };

    this.showErrorModal = true;
  }

  /**
   * Clean error message (remove technical details)
   */
  private cleanErrorMessage(message: string): string {
    if (!message) return '';

    // Remove technical prefixes and clean up the message
    return message
      .replace(/^[A-Z_]+:\s*/, '') // Remove error codes like "INVALID_FORMAT: "
      .replace(/\s+/g, ' ') // Normalize whitespace
      .trim();
  }

  /**
   * Close success modal
   */
  closeSuccessModal(): void {
    this.showSuccessModal = false;
    this.validationSuccessDetails = null;
  }

  /**
   * Download declaration PDF
   */
  downloadDeclarationPDF(): void {
    if (!this.selectedDeclaration) {
      console.error('No declaration selected for PDF download');
      return;
    }

    // Only allow PDF download for VALIDE declarations
    if (this.selectedDeclaration.status !== 'VALIDE') {
      alert('Le PDF ne peut être téléchargé que pour les déclarations validées.');
      return;
    }

    this.isDownloadingPDF = true;

    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      console.error('No authentication token found');
      this.isDownloadingPDF = false;
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };

    // Call the PDF generation endpoint
    this.http.get(`${environment.apiUrl}/monthly-declarations/${this.selectedDeclaration.id}/pdf`,
      {
        headers,
        responseType: 'blob',
        observe: 'response'
      })
      .subscribe({
        next: (response) => {
          // Check if response is successful
          if (response.status === 200 && response.body) {
            // Create download link
            const url = window.URL.createObjectURL(response.body);
            const link = document.createElement('a');
            link.href = url;

            // Clean the declaration period for filename (replace / with -)
            const cleanPeriod = this.selectedDeclaration?.declaration_period?.replace('/', '-') || 'unknown';
            link.download = `declaration_${cleanPeriod}_${this.bureauInfo?.code || 'bureau'}.pdf`;

            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(url);

            this.isDownloadingPDF = false;
            console.log('PDF downloaded successfully');
          } else {
            this.isDownloadingPDF = false;
            alert('Erreur lors du téléchargement du PDF. Réponse invalide du serveur.');
          }
        },
        error: (error) => {
          console.error('Error downloading PDF:', error);
          this.isDownloadingPDF = false;

          // Try to extract error message from blob response
          if (error.error instanceof Blob) {
            error.error.text().then((text: string) => {
              try {
                const errorObj = JSON.parse(text);
                alert(errorObj.message || 'Erreur lors du téléchargement du PDF.');
              } catch (e) {
                alert('Erreur lors du téléchargement du PDF. Veuillez réessayer.');
              }
            });
          } else {
            // Show user-friendly error message based on status
            if (error.status === 404) {
              alert('Déclaration non trouvée. Veuillez réessayer.');
            } else if (error.status === 403) {
              alert('Accès non autorisé. Veuillez vous reconnecter.');
            } else if (error.status === 400) {
              alert('Le PDF ne peut être téléchargé que pour les déclarations validées.');
            } else {
              alert('Erreur lors du téléchargement du PDF. Veuillez réessayer.');
            }
          }
        }
      });
  }

  /**
   * Close error modal
   */
  closeErrorModal(): void {
    this.showErrorModal = false;
    this.validationErrorSummary = null;
  }

  /**
   * View detailed validation errors
   */
  viewValidationErrors(): void {
    if (this.validationErrorData) {
      const encodedData = encodeURIComponent(JSON.stringify(this.validationErrorData));
      this.router.navigate(['/validation-errors'], { queryParams: { data: encodedData } });
    }
    this.closeErrorModal();
  }

  /**
   * Export declarations to CSV
   */
  exportToCSV(): void {
    if (this.monthlyDeclarations.length === 0) {
      alert('Aucune déclaration à exporter');
      return;
    }

    const headers = [
      'Bureau',
      'Code Bureau',
      'Période',
      'Statut',
      'Nb Opérations',
      'Achats',
      'Ventes',
      'Montant Achats (TND)',
      'Montant Ventes (TND)',
      'Total (TND)'
    ];

    const csvContent = [
      headers.join(','),
      ...this.monthlyDeclarations.map((decl: MonthlyDeclarationData) => [
        this.bureauInfo?.name || 'N/A',
        this.bureauInfo?.code || 'N/A',
        `${decl.month_name} ${decl.year}`,
        this.getStatusLabel(decl.status),
        decl.total_operations,
        decl.total_achats,
        decl.total_ventes,
        decl.total_amount_achats,
        decl.total_amount_ventes,
        (decl.total_amount_achats || 0) + (decl.total_amount_ventes || 0)
      ].join(','))
    ].join('\n');

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', `declarations_mensuelles_${new Date().getFullYear()}.csv`);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }



}
