import { Component } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { catchError } from 'rxjs/operators';
import { of } from 'rxjs';
import { environment } from '../../../environments/environment';

interface ValidationError {
  field?: string;
  message: string;
  code?: string;
  severity?: 'error' | 'warning';
  line_number?: number;
  operation_index?: number;
  field_path?: string;
  suggested_fix?: string;
}

interface ValidationResult {
  is_valid: boolean;
  errors?: ValidationError[];
  warnings?: ValidationError[];
  summary?: {
    total_operations: number;
    total_errors: number;
    total_warnings: number;
    bureau_code: string;
    declaration_period: string;
    validation_timestamp?: string;
  };
}

@Component({
  selector: 'app-file-validation-test',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './file-validation-test.component.html',
  styleUrls: ['./file-validation-test.component.scss']
})
export class FileValidationTestComponent {
  selectedFile: File | null = null;
  isValidating = false;
  validationResult: ValidationResult | null = null;
  errorMessage = '';

  private readonly apiUrl = environment.apiUrl;

  constructor(
    private http: HttpClient,
    private router: Router
  ) {}

  onFileSelected(event: any): void {
    const file = event.target.files[0];
    if (file && (file.type === 'application/json' || file.type === 'application/pdf' || file.name.endsWith('.json') || file.name.endsWith('.pdf'))) {
      this.selectedFile = file;
      this.validationResult = null;
      this.errorMessage = '';
    } else {
      this.errorMessage = 'Veuillez sélectionner un fichier JSON ou PDF valide';
      this.selectedFile = null;
    }
  }

  validateFile(): void {
    if (!this.selectedFile) {
      this.errorMessage = 'Aucun fichier sélectionné';
      return;
    }

    this.isValidating = true;
    this.errorMessage = '';
    this.validationResult = null;

    if (this.selectedFile.name.endsWith('.json')) {
      this.validateJSONFile();
    } else if (this.selectedFile.name.endsWith('.pdf')) {
      this.validatePDFFile();
    } else {
      this.isValidating = false;
      this.errorMessage = 'Format de fichier non supporté';
    }
  }

  private validateJSONFile(): void {
    const reader = new FileReader();
    reader.onload = (e) => {
      try {
        const jsonContent = JSON.parse(e.target?.result as string);
        this.callValidationAPI(jsonContent);
      } catch (error) {
        this.isValidating = false;
        this.errorMessage = 'Fichier JSON invalide';
      }
    };
    reader.readAsText(this.selectedFile!);
  }

  private validatePDFFile(): void {
    if (!this.selectedFile) return;

    const formData = new FormData();
    formData.append('declaration_file', this.selectedFile);

    this.http.post<ValidationResult>(`${this.apiUrl}/declaration/validate-file`, formData)
      .pipe(
        catchError(error => {
          console.error('Erreur validation PDF:', error);
          this.isValidating = false;

          if (error.status === 422 && error.error) {
            return of(error.error);
          }

          return of({
            is_valid: false,
            errors: [{
              field: 'file',
              message: 'Erreur lors de la validation du fichier PDF',
              code: 'PDF_VALIDATION_ERROR',
              severity: 'error'
            }]
          } as ValidationResult);
        })
      )
      .subscribe({
        next: (result) => {
          this.validationResult = result;
          this.isValidating = false;
        },
        error: (error) => {
          this.errorMessage = 'Erreur lors de la validation PDF';
          this.isValidating = false;
          console.error('Erreur:', error);
        }
      });
  }

  private callValidationAPI(jsonData: any): void {
    this.http.post<any>(`${this.apiUrl}/bct/test-simple`, jsonData)
      .pipe(
        catchError(error => {
          console.error('Erreur validation:', error);
          this.isValidating = false;

          // Si c'est une erreur 422 avec des détails de validation
          if (error.status === 422 && error.error) {
            const validationResult = error.error;
            // Nettoyer les messages d'erreur
            if (validationResult.errors) {
              validationResult.errors = validationResult.errors.map((err: any) => ({
                ...err,
                message: this.cleanErrorMessage(err.message),
                suggested_fix: err.suggested_fix ? this.cleanErrorMessage(err.suggested_fix) : undefined
              }));
            }
            return of(validationResult);
          }

          // Erreur système générique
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
          } as ValidationResult);
        })
      )
      .subscribe({
        next: (result) => {
          // Convert backend response to ValidationResult format
          if (result.success && result.validation_result) {
            const validation = result.validation_result;
            this.validationResult = {
              is_valid: validation.is_valid,
              errors: validation.errors || [],
              warnings: validation.warnings || [],
              summary: {
                total_operations: result.data?.operations_count || 0,
                total_errors: validation.errors_count || 0,
                total_warnings: validation.warnings_count || 0,
                bureau_code: result.data?.bureau_code || '',
                declaration_period: result.data?.declaration_period || '',
                validation_timestamp: validation.timestamp
              }
            };
          } else {
            // Handle error response
            this.validationResult = {
              is_valid: false,
              errors: [{
                field: 'system',
                message: result.error || 'Erreur de validation',
                code: 'VALIDATION_ERROR',
                severity: 'error'
              }],
              warnings: [],
              summary: {
                total_operations: 0,
                total_errors: 1,
                total_warnings: 0,
                bureau_code: '',
                declaration_period: '',
                validation_timestamp: new Date().toISOString()
              }
            };
          }

          this.isValidating = false;

          // Si il y a des erreurs, rediriger vers la page d'erreurs détaillées
          if (this.validationResult && !this.validationResult.is_valid &&
              (this.validationResult.errors?.length || 0) > 0) {

            const errorData = {
              declaration: {
                period: this.validationResult.summary?.declaration_period || 'Période inconnue',
                bureau: this.validationResult.summary?.bureau_code || 'Bureau inconnu',
                total_operations: this.validationResult.summary?.total_operations || 0
              },
              errors: this.validationResult.errors || [],
              warnings: this.validationResult.warnings || [],
              timestamp: new Date().toISOString()
            };

            // Rediriger vers la page d'erreurs avec les données
            const encodedData = encodeURIComponent(JSON.stringify(errorData));
            this.router.navigate(['/validation-errors'], { queryParams: { data: encodedData } });
          }
        },
        error: (error) => {
          this.errorMessage = 'Erreur lors de la validation';
          this.isValidating = false;
          console.error('Erreur:', error);
        }
      });
  }

  downloadExampleFile(format: 'json' | 'pdf' = 'json'): void {
    // TODO: Replace with actual template data from backend API
    // For now, disable example file download until proper templates are available
    console.warn('Example file download disabled - no mock data available');
    alert('Fonctionnalité temporairement désactivée - intégration backend requise');
  }



  getSeverityIcon(severity?: string): string {
    switch (severity) {
      case 'error':
        return 'fas fa-times-circle';
      case 'warning':
        return 'fas fa-exclamation-triangle';
      default:
        return 'fas fa-info-circle';
    }
  }

  getSeverityClass(severity?: string): string {
    switch (severity) {
      case 'error':
        return 'error';
      case 'warning':
        return 'warning';
      default:
        return 'info';
    }
  }

  resetValidation(): void {
    this.selectedFile = null;
    this.validationResult = null;
    this.errorMessage = '';
    this.isValidating = false;
  }

  getErrorLocation(error: ValidationError): string {
    if (error.operation_index !== undefined) {
      return `Opération ${error.operation_index + 1}`;
    }
    if (error.field?.includes('header')) {
      return 'En-tête';
    }
    if (error.field?.includes('details[')) {
      const match = error.field.match(/details\[(\d+)\]/);
      if (match) {
        return `Opération ${parseInt(match[1]) + 1}`;
      }
    }
    return '';
  }

  getFieldDisplayName(field?: string): string {
    if (!field) return '';

    const fieldMappings: { [key: string]: string } = {
      'operation_type': 'Type d\'opération',
      'currency_code': 'Code devise',
      'currency_amount': 'Montant en devise',
      'exchange_rate': 'Taux de change',
      'dinar_counter_value': 'Contre-valeur en dinars',
      'client_last_name': 'Nom du client',
      'client_first_name': 'Prénom du client',
      'client_identifier_code': 'Code d\'identification client',
      'operation_date': 'Date d\'opération',
      'cashier_id': 'ID Caissier',
      'bureau_identifier': 'Identifiant bureau',
      'office_id': 'ID Bureau',
      'declaration_period': 'Période de déclaration',
      'counter_value_dinars': 'Contre-valeur totale',
      'number_of_entries': 'Nombre d\'écritures',
      'authorized_intermediary_for_sale': 'Intermédiaire agréé vente',
      'authorized_intermediary_for_domiciliation': 'Intermédiaire domiciliation',
      'client_nationality': 'Nationalité client',
      'country_of_origin_code': 'Code pays d\'origine'
    };

    // Extraire le nom du champ de base
    const baseField = field.replace(/^(header\.|details\[\d+\]\.)/, '');
    const displayName = fieldMappings[baseField] || baseField;

    // Ajouter le contexte
    if (field.includes('header.')) {
      return `${displayName} (En-tête)`;
    }
    if (field.includes('details[')) {
      const match = field.match(/details\[(\d+)\]/);
      if (match) {
        return `${displayName} (Opération ${parseInt(match[1]) + 1})`;
      }
    }

    return displayName;
  }

  exportErrorReport(): void {
    if (!this.validationResult || this.validationResult.is_valid) return;

    const report = {
      file_name: this.selectedFile?.name || 'fichier_inconnu',
      validation_date: new Date().toISOString(),
      summary: {
        total_errors: this.validationResult.errors?.length || 0,
        total_warnings: this.validationResult.warnings?.length || 0,
        total_operations: this.validationResult.summary?.total_operations || 0,
        is_valid: false
      },
      errors: this.validationResult.errors?.map((error, index) => ({
        error_number: index + 1,
        field: error.field,
        field_display_name: this.getFieldDisplayName(error.field),
        location: this.getErrorLocation(error),
        message: error.message,
        code: error.code,
        severity: error.severity || 'error',
        suggested_fix: error.suggested_fix,
        line_number: error.line_number,
        operation_index: error.operation_index
      })) || [],
      warnings: this.validationResult.warnings || []
    };

    const dataStr = JSON.stringify(report, null, 2);
    const dataBlob = new Blob([dataStr], { type: 'application/json' });
    const url = URL.createObjectURL(dataBlob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `rapport_erreurs_${this.selectedFile?.name?.replace('.json', '') || 'validation'}_${new Date().toISOString().split('T')[0]}.json`;
    link.click();
    URL.revokeObjectURL(url);
  }

  /**
   * Nettoie les messages d'erreur des caractères d'échappement
   */
  private cleanErrorMessage(message: string): string {
    if (!message) return '';

    return message
      .replace(/\\u0027/g, "'")  // Apostrophes
      .replace(/\\"/g, '"')      // Guillemets
      .replace(/\\\//g, '/')     // Slashes
      .replace(/\\n/g, '\n')     // Nouvelles lignes
      .replace(/\\t/g, '\t')     // Tabulations
      .replace(/\s+/g, ' ')      // Espaces multiples
      .trim();
  }
}
