import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { MonthlyDeclarationsService } from '../../services/monthly-declarations.service';
import { AuthService, User } from '../../services/auth.service';
import { catchError, of } from 'rxjs';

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



interface DeclarationFilters {
  month?: string;
  year?: string;
  bureau_id?: string;
}



interface OperationFilters {
  month?: string;
  year?: string;
  bureau_id?: string;
  currency?: string;
  operation_type?: string;
  limit?: number;
  offset?: number;
}

interface PaginationInfo {
  total: number;
  limit: number;
  offset: number;
  has_more: boolean;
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

    this.http.get<MyDeclarationsResponse>('http://localhost:8000/api/monthly-declarations/my-declarations', { headers }).subscribe({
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

    this.http.get<DeclarationOperationsResponse>(`http://localhost:8000/api/monthly-declarations/my-declarations/${declarationId}/operations`, { headers }).subscribe({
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
      'REJETEE': 'Rejetée'
    };
    return statusLabels[status] || status;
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
   * Load demo declarations when API is not available (if needed)
   */
  private loadDemoDeclarations(): void {
    // This method can be implemented if demo data is needed
    // For now, we'll rely on the real API
  }

  /**
   * Generate demo operations
   */
  private generateDemoOperations(count: number): any[] {
    const operations: any[] = [];
    const currencies = [
      { name: 'Euro', code: '978' },
      { name: 'Dollar US', code: '840' },
      { name: 'Livre Sterling', code: '826' }
    ];

    const types = [
      { label: 'Achat direct', code: 'A0' },
      { label: 'Vente directe', code: 'V0' },
      { label: 'Achat banque', code: 'A1' },
      { label: 'Vente banque', code: 'V1' }
    ];

    const clients = [
      'Jean Dupont', 'Marie Martin', 'Ahmed Ben Ali', 'Fatma Trabelsi'
    ];

    for (let i = 0; i < count; i++) {
      const currency = currencies[i % currencies.length];
      const type = types[i % types.length];
      const client = clients[i % clients.length];

      operations.push({
        id: `OP-${(i + 1).toString().padStart(6, '0')}`,
        date: new Date(2025, 0, Math.floor(Math.random() * 30) + 1).toISOString(),
        operation_number: `OP2025${(i + 1).toString().padStart(4, '0')}`,
        type_label: type.label,
        currency_name: currency.name,
        currency_code: currency.code,
        currency_amount: 1000 + Math.random() * 5000,
        exchange_rate: 2.5 + Math.random() * 2,
        dinar_counter_value: (1000 + Math.random() * 5000) * (2.5 + Math.random() * 2),
        client_name: client,
        client_identifier_code: `${Math.floor(Math.random() * 90000000) + 10000000}`,
        status: Math.random() > 0.2 ? 'VALIDEE' : 'EN_ATTENTE',
        bureau: {
          id: `${Math.floor(Math.random() * 10) + 1}`,
          name: `Bureau ${Math.floor(Math.random() * 10) + 1}`,
          code: `BC${Math.floor(Math.random() * 100) + 1}`
        }
      });
    }

    return operations;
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
  updateDeclarationStatus(declarationId: number, status: 'ACCEPTEE' | 'REJETEE', validationResult: any): void {
    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      console.error('No authentication token found');
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };
    const updateData = {
      status: status,
      bct_validation_result: validationResult,
      bct_validation_message: status === 'ACCEPTEE' ? 'Déclaration acceptée par la BCT' : 'Déclaration rejetée par la BCT'
    };

    this.http.put(`http://localhost:8000/api/monthly-declarations/${declarationId}/status`, updateData, { headers })
      .subscribe({
        next: (response) => {
          console.log('Declaration status updated:', response);
          // Update local declaration status
          if (this.selectedDeclaration) {
            this.selectedDeclaration.status = status;
          }
          // Reload declarations to reflect changes
          this.loadMyDeclarations();
        },
        error: (error) => {
          console.error('Error updating declaration status:', error);
        }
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

    this.isDeclaringToBCT = true;

    // Format the declaration data for BCT validation
    const bctData = this.formatDeclarationForBCT(this.selectedDeclaration, this.declarationOperations);

    // Call BCT validation API (same as file validation test)
    this.http.post<any>('http://localhost:8000/api/bct/test-simple', bctData)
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
              // Update status to ACCEPTEE and show success modal
              this.updateDeclarationStatus(this.selectedDeclaration!.id, 'ACCEPTEE', validation);
              this.validationSuccessDetails = {
                period: this.selectedDeclaration?.declaration_period,
                bureau: this.bureauInfo?.name || 'Bureau inconnu',
                operations_count: result.data?.operations_count || this.declarationOperations.length,
                timestamp: new Date().toISOString()
              };
              this.showSuccessModal = true;
            } else {
              // Update status to REJETEE and show error modal
              this.updateDeclarationStatus(this.selectedDeclaration!.id, 'REJETEE', validation);
              this.handleValidationErrors(validation, result.data);
            }
          } else if (!result.is_valid) {
            // Direct validation result (error case) - update status to REJETEE
            this.updateDeclarationStatus(this.selectedDeclaration!.id, 'REJETEE', result);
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
  }

  /**
   * Format declaration data for BCT validation API
   */
  private formatDeclarationForBCT(declaration: MonthlyDeclarationData, operations: any[]): any {
    return {
      declaration_period: declaration.declaration_period,
      bureau_code: this.bureauInfo?.code || 'UNKNOWN',
      operations: operations.map((op, index) => ({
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

    this.isDownloadingPDF = true;

    const token = localStorage.getItem('bridge_auth_token');
    if (!token) {
      console.error('No authentication token found');
      this.isDownloadingPDF = false;
      return;
    }

    const headers = { 'Authorization': `Bearer ${token}` };

    // Call the PDF generation endpoint
    this.http.get(`http://localhost:8000/api/monthly-declarations/${this.selectedDeclaration.id}/pdf`,
      {
        headers,
        responseType: 'blob'
      })
      .subscribe({
        next: (pdfBlob) => {
          // Create download link
          const url = window.URL.createObjectURL(pdfBlob);
          const link = document.createElement('a');
          link.href = url;
          link.download = `declaration_${this.selectedDeclaration?.declaration_period}_${this.bureauInfo?.code || 'bureau'}.pdf`;
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
          window.URL.revokeObjectURL(url);

          this.isDownloadingPDF = false;
        },
        error: (error) => {
          console.error('Error downloading PDF:', error);
          this.isDownloadingPDF = false;
          alert('Erreur lors du téléchargement du PDF. Veuillez réessayer.');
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
