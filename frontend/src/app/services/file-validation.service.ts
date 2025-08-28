import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders, HttpParams } from '@angular/common/http';
import { Observable, BehaviorSubject } from 'rxjs';
import { tap, catchError } from 'rxjs/operators';
import { environment } from '../../environments/environment';

export interface ValidationError {
  code: string;
  message: string;
  context: string;
  field?: string;
  line?: number;
  severity: string;
}

export interface ValidationResult {
  isValid: boolean;
  errorCount: number;
  warningCount: number;
  errors: ValidationError[];
  warnings: ValidationError[];
}

export interface DeclarationFile {
  id: number;
  filename: string;
  file_type: string;
  file_size: number;
  validation_status: 'PENDING' | 'VALID' | 'INVALID' | 'ERROR';
  declaration_period?: string;
  operations_count?: number;
  total_amount?: string;
  uploaded_at: string;
  validated_at?: string;
  uploaded_by: string;
  has_errors: boolean;
  has_warnings: boolean;
  errors_count: number;
  warnings_count: number;
  bureau?: {
    id: number;
    name: string;
    code: string;
  };
  validation_errors?: ValidationError[];
  validation_warnings?: ValidationError[];
  extracted_data?: any;
}

export interface FileUploadResponse {
  success: boolean;
  message: string;
  data?: {
    file_id: number;
    filename: string;
    validation_status: string;
    is_valid: boolean;
    errors_count: number;
    warnings_count: number;
    operations_count?: number;
    total_amount?: string;
    uploaded_at: string;
    validation_details: {
      errors: ValidationError[];
      warnings: ValidationError[];
    };
  };
}

export interface FileStats {
  status_counts: {
    PENDING: number;
    VALID: number;
    INVALID: number;
    ERROR: number;
  };
  file_type_stats: Array<{
    fileType: string;
    count: number;
    avgSize: number;
  }>;
  recent_errors: Array<{
    id: number;
    filename: string;
    validation_status: string;
    uploaded_at: string;
    errors_count: number;
  }>;
  total_files: number;
}

@Injectable({
  providedIn: 'root'
})
export class FileValidationService {
  private readonly apiUrl = `${environment.apiUrl}/file-validation`;

  // État de chargement
  private loadingSubject = new BehaviorSubject<boolean>(false);
  public loading$ = this.loadingSubject.asObservable();

  // Liste des fichiers
  private filesSubject = new BehaviorSubject<DeclarationFile[]>([]);
  public files$ = this.filesSubject.asObservable();

  // Statistiques
  private statsSubject = new BehaviorSubject<FileStats | null>(null);
  public stats$ = this.statsSubject.asObservable();

  constructor(private http: HttpClient) {}

  /**
   * Upload et validation d'un fichier
   */
  uploadFile(file: File, bureauId: number, declarationPeriod?: string): Observable<FileUploadResponse> {
    this.setLoading(true);

    const formData = new FormData();
    formData.append('file', file);
    formData.append('bureau_id', bureauId.toString());

    if (declarationPeriod) {
      formData.append('declaration_period', declarationPeriod);
    }

    return this.http.post<FileUploadResponse>(`${this.apiUrl}/upload`, formData).pipe(
      tap(() => this.setLoading(false)),
      catchError(error => {
        this.setLoading(false);
        throw error;
      })
    );
  }

  /**
   * Récupère la liste des fichiers pour un bureau
   */
  getFilesList(bureauId: number, status?: string, period?: string, limit?: number): Observable<{success: boolean, data: DeclarationFile[], total: number}> {
    this.setLoading(true);

    let params = new HttpParams();
    if (status) params = params.set('status', status);
    if (period) params = params.set('period', period);
    if (limit) params = params.set('limit', limit.toString());

    return this.http.get<{success: boolean, data: DeclarationFile[], total: number}>(`${this.apiUrl}/files/${bureauId}`, { params }).pipe(
      tap(response => {
        if (response.success) {
          this.filesSubject.next(response.data);
        }
        this.setLoading(false);
      }),
      catchError(error => {
        this.setLoading(false);
        throw error;
      })
    );
  }

  /**
   * Récupère les détails d'un fichier
   */
  getFileDetails(fileId: number): Observable<{success: boolean, data: DeclarationFile}> {
    return this.http.get<{success: boolean, data: DeclarationFile}>(`${this.apiUrl}/file/${fileId}`);
  }

  /**
   * Récupère les statistiques pour un bureau
   */
  getStats(bureauId: number): Observable<{success: boolean, data: FileStats}> {
    return this.http.get<{success: boolean, data: FileStats}>(`${this.apiUrl}/stats/${bureauId}`).pipe(
      tap(response => {
        if (response.success) {
          this.statsSubject.next(response.data);
        }
      })
    );
  }

  /**
   * Rafraîchit la liste des fichiers
   */
  refreshFiles(bureauId: number): void {
    this.getFilesList(bureauId).subscribe();
  }

  /**
   * Rafraîchit les statistiques
   */
  refreshStats(bureauId: number): void {
    this.getStats(bureauId).subscribe();
  }

  /**
   * Filtre les fichiers par statut
   */
  filterFilesByStatus(status: string): DeclarationFile[] {
    const currentFiles = this.filesSubject.value;
    return currentFiles.filter(file => file.validation_status === status);
  }

  /**
   * Filtre les fichiers par période
   */
  filterFilesByPeriod(period: string): DeclarationFile[] {
    const currentFiles = this.filesSubject.value;
    return currentFiles.filter(file => file.declaration_period === period);
  }

  /**
   * Obtient les fichiers avec erreurs
   */
  getFilesWithErrors(): DeclarationFile[] {
    const currentFiles = this.filesSubject.value;
    return currentFiles.filter(file => file.has_errors);
  }

  /**
   * Obtient les fichiers valides
   */
  getValidFiles(): DeclarationFile[] {
    const currentFiles = this.filesSubject.value;
    return currentFiles.filter(file => file.validation_status === 'VALID');
  }

  /**
   * Formate la taille du fichier
   */
  formatFileSize(bytes: number): string {
    if (bytes === 0) return '0 B';

    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));

    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  }

  /**
   * Formate le montant
   */
  formatAmount(amount: string | number): string {
    if (!amount) return '0.000';

    const num = typeof amount === 'string' ? parseFloat(amount) : amount;
    return new Intl.NumberFormat('fr-TN', {
      minimumFractionDigits: 3,
      maximumFractionDigits: 3
    }).format(num);
  }

  /**
   * Obtient la couleur du statut
   */
  getStatusColor(status: string): string {
    switch (status) {
      case 'VALID': return 'success';
      case 'INVALID': return 'danger';
      case 'ERROR': return 'danger';
      case 'PENDING': return 'warning';
      default: return 'secondary';
    }
  }

  /**
   * Obtient le libellé du statut
   */
  getStatusLabel(status: string): string {
    switch (status) {
      case 'VALID': return 'Valide';
      case 'INVALID': return 'Invalide';
      case 'ERROR': return 'Erreur';
      case 'PENDING': return 'En attente';
      default: return status;
    }
  }

  /**
   * Vérifie si un fichier peut être retraité
   */
  canRetryFile(file: DeclarationFile): boolean {
    return ['INVALID', 'ERROR'].includes(file.validation_status);
  }

  /**
   * Obtient les types de fichiers supportés
   */
  getSupportedFileTypes(): string[] {
    return ['pdf', 'csv', 'json', 'txt'];
  }

  /**
   * Valide un fichier avant upload
   */
  validateFileBeforeUpload(file: File): {valid: boolean, message?: string} {
    // Vérifier la taille (max 50MB)
    if (file.size > 50 * 1024 * 1024) {
      return {valid: false, message: 'Le fichier est trop volumineux (max 50MB)'};
    }

    // Vérifier l'extension
    const extension = file.name.split('.').pop()?.toLowerCase();
    if (!extension || !this.getSupportedFileTypes().includes(extension)) {
      return {valid: false, message: 'Type de fichier non supporté'};
    }

    return {valid: true};
  }

  /**
   * Récupère les détails de validation d'un fichier
   */
  getValidationDetails(fileId: number): Observable<{success: boolean, data: {errors: ValidationError[], warnings: ValidationError[]}}> {
    const url = `${this.apiUrl}/files/${fileId}/validation-details`;

    return this.http.get<{success: boolean, data: {errors: ValidationError[], warnings: ValidationError[]}}>(url).pipe(
      catchError(error => {
        console.error('Erreur lors de la récupération des détails de validation:', error);
        throw error;
      })
    );
  }

  private setLoading(loading: boolean): void {
    this.loadingSubject.next(loading);
  }
}
