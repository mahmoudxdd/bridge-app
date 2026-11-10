import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Observable, throwError } from 'rxjs';
import { catchError, map } from 'rxjs/operators';
import { AuthService } from './auth.service';
import { environment } from '../../environments/environment';

export interface MonthlyDeclaration {
  year: number;
  month: number;
  month_name: string;
  total_operations: number;
  total_achats: number;
  total_ventes: number;
  total_amount_achats: number;
  total_amount_ventes: number;
  status: 'BROUILLON' | 'SOUMISE' | 'ACCEPTEE' | 'REJETEE';
  date_creation?: string;
  date_submission?: string;
  operations: Operation[];
}

// BCT Format Interfaces
export interface BctHeader {
  record_type: string; // "E"
  office_id: string;
  declaration_period: string; // "MM/YYYY" format
  counter_value_dinars: string;
  number_of_entries: string;
}

export interface BctDetail {
  record_type: string; // "D"
  bureau_identifier: string;
  cashier_id: string;
  operation_date: string;
  currency_amount: string;
  currency_code: string;
  currency_denominations?: string;
  exchange_rate?: string;
  dinar_counter_value?: string;
  operation_type: string;
  operation_nature_code_av?: string;
  operation_nature_code_bp?: string;
  client_identifier_type?: string;
  client_identifier_code?: string;
  client_last_name?: string;
  client_first_name?: string;
  client_nationality?: string;
  country_of_origin_code?: string;
  purchase_voucher_number?: string;
  sale_voucher_ia?: string;
  initial_purchase_voucher_nr?: string;
  initial_purchase_intermediary_nr?: string;
  authorized_intermediary_for_domiciliation?: string;
  account_withdrawal_voucher?: string;
  account_deposit_voucher?: string;
  authorized_intermediary_for_sale?: string;
  emission_voucher_number?: string;
  transaction_reference?: string;
  bct_authorization_number?: string;
  bct_authorization_date?: string;
  mission_order_number?: string;
  mission_order_date?: string;
}

export interface BctOperation {
  header: BctHeader;
  detail: BctDetail;
}

export interface BctMonthlyDeclaration {
  declaration_period: string; // "MM/YYYY" format
  bureau_code: string;
  year: number;
  month: number;
  month_name: string;
  total_operations: number;
  total_achats: number;
  total_ventes: number;
  total_amount_achats: number;
  total_amount_ventes: number;
  status: 'BROUILLON' | 'SOUMISE' | 'VALIDEE' | 'REJETEE';
  date_creation?: string;
  date_submission?: string;
  operations: BctOperation[];
}

export interface Operation {
  id: string;
  date: string;
  operation_number: string;
  type_label: string;
  currency_name: string;
  currency_code: string;
  currency_amount: number;
  exchange_rate?: number;
  dinar_counter_value?: number;
  client_name: string;
  client_identifier_code: string;
  status: 'EN_ATTENTE' | 'ACCEPTEE' | 'DECLAREE';
  bureau: {
    id: string;
    name: string;
    code: string;
  };
}

export interface Bureau {
  id: string; // Changé de number à string pour correspondre à BureauChange
  code: string;
  name: string;
  licenseNumber?: string;
  address?: string;
  city?: string;
  phone?: string;
  email?: string;
  isActive?: boolean;
}

export interface MonthlyDeclarationsResponse {
  success: boolean;
  data: MonthlyDeclaration[];
  bureau: Bureau;
  message?: string;
}

export interface AllBureauxDeclarationsResponse {
  success: boolean;
  data: {
    bureau: Bureau;
    declarations: MonthlyDeclaration[];
  }[];
  filters?: {
    month?: string;
    year?: string;
  };
  message?: string;
}

export interface BureauStatistics {
  total_operations: number;
  total_achats: number;
  total_ventes: number;
  montant_total_achats: number;
  montant_total_ventes: number;
  montant_total: number;
}

export interface BureauOperationDetail {
  id: number;
  type: string;
  date: string;
  devise: string;
  montant_devise: number;
  taux_change: number;
  montant_tnd: number;
  client_nom: string;
  client_prenom: string;
  client_cin: string;
  caissier_id: string;
  created_at: string;
}

export interface CentralBankDashboardResponse {
  success: boolean;
  data: {
    bureau: {
      id: number;
      code: string;
      name: string;
      license_number: string;
      address: string;
      city: string;
      phone: string;
      email: string;
      manager_name?: string;
      is_active: boolean;
      created_at: string;
    };
    statistics: BureauStatistics;
    operations: BureauOperationDetail[];
    last_operation_date: string | null;
  }[];
  filters: {
    month: string | null;
    year: string;
  };
  summary: {
    total_bureaux: number;
    total_operations_all: number;
    total_montant_all: number;
  };
}

export interface AllOperationsResponse {
  success: boolean;
  data: Operation[];
  pagination: {
    total: number;
    limit: number;
    offset: number;
    has_more: boolean;
  };
  filters?: {
    month?: string;
    year?: string;
    bureau_id?: string;
    currency?: string;
    operation_type?: string;
  };
  message?: string;
}

export interface StatisticsResponse {
  success: boolean;
  data: {
    total_operations: number;
    total_bureaux: number;
    total_achats: number;
    total_ventes: number;
    total_amount_achats: number;
    total_amount_ventes: number;
    currencies: Array<{
      code: string;
      name: string;
      total_operations: number;
      total_amount: number;
    }>;
    monthly_breakdown: Array<{
      month: string;
      operations: number;
      achats: number;
      ventes: number;
      amount: number;
    }>;
  };
  filters?: {
    month?: string;
    year?: string;
  };
  message?: string;
}

@Injectable({
  providedIn: 'root'
})
export class MonthlyDeclarationsService {
  private readonly baseUrl = environment.apiUrl;
  private _isLoading = false;
  private _error: string | null = null;

  constructor(
    private http: HttpClient,
    private authService: AuthService
  ) {}

  get isLoading(): boolean {
    return this._isLoading;
  }

  get error(): string | null {
    return this._error;
  }

  private getAuthHeaders(): HttpHeaders {
    const token = this.authService.getToken();
    return new HttpHeaders({
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json'
    });
  }

  /**
   * Récupère les déclarations mensuelles pour un bureau spécifique
   */
  getMonthlyDeclarations(bureauId: string): Observable<MonthlyDeclarationsResponse> {
    this._isLoading = true;
    this._error = null;

    return this.http.get<MonthlyDeclarationsResponse>(
      `${this.baseUrl}/monthly-declarations/${bureauId}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      map(response => {
        this._isLoading = false;
        return response;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.error?.message || 'Erreur lors du chargement des déclarations';
        return throwError(() => error);
      })
    );
  }

  /**
   * Récupère le dashboard complet pour la banque centrale avec tous les détails
   */
  getCentralBankDashboard(month?: string, year?: string): Observable<CentralBankDashboardResponse> {
    this._isLoading = true;
    this._error = null;

    let params = '';
    if (month || year) {
      const queryParams = new URLSearchParams();
      if (month) queryParams.append('month', month);
      if (year) queryParams.append('year', year);
      params = '?' + queryParams.toString();
    }

    return this.http.get<CentralBankDashboardResponse>(
      `${this.baseUrl}/monthly-declarations/central-bank-dashboard${params}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      map(response => {
        this._isLoading = false;
        return response;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.error?.message || 'Erreur lors du chargement du dashboard';
        return throwError(() => error);
      })
    );
  }

  /**
   * Récupère les déclarations mensuelles pour tous les bureaux
   */
  getAllBureauxDeclarations(month?: string, year?: string): Observable<AllBureauxDeclarationsResponse> {
    this._isLoading = true;
    this._error = null;

    let params = '';
    if (month || year) {
      const queryParams = new URLSearchParams();
      if (month) queryParams.append('month', month);
      if (year) queryParams.append('year', year);
      params = '?' + queryParams.toString();
    }

    return this.http.get<AllBureauxDeclarationsResponse>(
      `${this.baseUrl}/monthly-declarations/all-bureaux${params}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      map(response => {
        this._isLoading = false;
        return response;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.error?.message || 'Erreur lors du chargement des déclarations';
        return throwError(() => error);
      })
    );
  }

  /**
   * Récupère les détails d'une déclaration mensuelle spécifique
   */
  getMonthlyDeclarationDetails(bureauId: number, year: number, month: number): Observable<MonthlyDeclarationsResponse> {
    this._isLoading = true;
    this._error = null;

    return this.http.get<MonthlyDeclarationsResponse>(
      `${this.baseUrl}/monthly-declarations/${bureauId}/${year}/${month}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      map(response => {
        this._isLoading = false;
        return response;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.error?.message || 'Erreur lors du chargement des détails';
        return throwError(() => error);
      })
    );
  }

  /**
   * Récupère toutes les opérations avec filtrage
   */
  getAllOperations(filters?: {
    month?: string;
    year?: string;
    bureau_id?: string;
    currency?: string;
    operation_type?: string;
    limit?: number;
    offset?: number;
  }): Observable<AllOperationsResponse> {
    let params = '';
    if (filters) {
      const queryParams = new URLSearchParams();
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          queryParams.append(key, value.toString());
        }
      });
      params = '?' + queryParams.toString();
    }

    return this.http.get<AllOperationsResponse>(`${this.baseUrl}/monthly-declarations/operations/all${params}`, {
      headers: this.getAuthHeaders()
    });
  }

  /**
   * Récupère les statistiques
   */
  getStatistics(month?: string, year?: string): Observable<StatisticsResponse> {
    let params = '';
    if (month || year) {
      const queryParams = new URLSearchParams();
      if (month) queryParams.append('month', month);
      if (year) queryParams.append('year', year);
      params = '?' + queryParams.toString();
    }

    return this.http.get<StatisticsResponse>(`${this.baseUrl}/monthly-declarations/statistics${params}`, {
      headers: this.getAuthHeaders()
    });
  }

  /**
   * Récupère toutes les déclarations de tous les bureaux pour un mois donné
   * API: GET /api/monthly-declarations/all-bureaux?month=1&year=2025
   */
  getAllBureauxDeclarationsForMonth(month: number, year: number): Observable<any> {
    const params = new URLSearchParams();
    params.append('month', month.toString());
    params.append('year', year.toString());

    return this.http.get<any>(
      `${this.baseUrl}/monthly-declarations/all-bureaux?${params.toString()}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      catchError(error => {
        console.error('Erreur lors du chargement des déclarations mensuelles:', error);
        return throwError(() => error);
      })
    );
  }

  /**
   * Récupère toutes les opérations pour un bureau spécifique avec pagination
   * API: GET /api/monthly-declarations/operations/all?month=1&year=2025&bureau_id=1&limit=50&offset=0
   */
  getBureauOperations(filters: {
    month: number;
    year: number;
    bureau_id: number;
    limit?: number;
    offset?: number;
  }): Observable<any> {
    const params = new URLSearchParams();
    params.append('month', filters.month.toString());
    params.append('year', filters.year.toString());
    params.append('bureau_id', filters.bureau_id.toString());
    params.append('limit', (filters.limit || 50).toString());
    params.append('offset', (filters.offset || 0).toString());

    return this.http.get<any>(
      `${this.baseUrl}/monthly-declarations/operations/all?${params.toString()}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      catchError(error => {
        console.error('Erreur lors du chargement des opérations du bureau:', error);
        return throwError(() => error);
      })
    );
  }

  /**
   * Get monthly declarations for the current logged-in bureau
   */
  getCurrentBureauDeclarations(month?: string, year?: string): Observable<MonthlyDeclarationsResponse> {
    const currentUser = this.authService.currentUserValue;
    if (!currentUser?.bureau?.id) {
      return throwError(() => new Error('No bureau associated with current user'));
    }

    this._isLoading = true;
    this._error = null;

    let params = '';
    if (month || year) {
      const queryParams = new URLSearchParams();
      if (month) queryParams.append('month', month);
      if (year) queryParams.append('year', year);
      params = '?' + queryParams.toString();
    }

    return this.http.get<MonthlyDeclarationsResponse>(
      `${this.baseUrl}/monthly-declarations/${currentUser.bureau.id}${params}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      map(response => {
        this._isLoading = false;
        return response;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.error?.message || 'Erreur lors du chargement des déclarations';
        return throwError(() => error);
      })
    );
  }

  /**
   * Get BCT format monthly declarations for the current logged-in bureau
   */
  getCurrentBureauBctDeclarations(): Observable<any> {
    const currentUser = this.authService.currentUserValue;
    if (!currentUser?.bureau?.id) {
      return throwError(() => new Error('No bureau associated with current user'));
    }

    this._isLoading = true;
    this._error = null;

    // Use the test endpoint to get BCT format data
    return this.http.get<any>(
      `${this.baseUrl}/monthly-declarations/test/${currentUser.bureau.id}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      map(response => {
        this._isLoading = false;
        return response;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.error?.message || 'Erreur lors du chargement des déclarations BCT';
        return throwError(() => error);
      })
    );
  }

  /**
   * Get operations for a specific monthly declaration
   */
  getDeclarationOperations(year: number, month: number): Observable<any> {
    const currentUser = this.authService.currentUserValue;
    if (!currentUser?.bureau?.id) {
      return throwError(() => new Error('No bureau associated with current user'));
    }

    this._isLoading = true;
    this._error = null;

    return this.http.get<any>(
      `${this.baseUrl}/monthly-declarations/${currentUser.bureau.id}/${year}/${month}`,
      { headers: this.getAuthHeaders() }
    ).pipe(
      map(response => {
        this._isLoading = false;
        return response;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.error?.message || 'Erreur lors du chargement des opérations';
        return throwError(() => error);
      })
    );
  }
}
