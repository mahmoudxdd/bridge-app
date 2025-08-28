import { Component } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { catchError } from 'rxjs/operators';
import { of } from 'rxjs';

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
  
  private apiUrl = 'http://127.0.0.1:8000/api';

  constructor(private http: HttpClient) {}

  onFileSelected(event: any): void {
    const file = event.target.files[0];
    if (file && file.type === 'application/json') {
      this.selectedFile = file;
      this.validationResult = null;
      this.errorMessage = '';
    } else {
      this.errorMessage = 'Veuillez sélectionner un fichier JSON valide';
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
    reader.readAsText(this.selectedFile);
  }

  private callValidationAPI(jsonData: any): void {
    this.http.post<ValidationResult>(`${this.apiUrl}/bct/test-validate`, jsonData)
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
          this.validationResult = result;
          this.isValidating = false;
        },
        error: (error) => {
          this.errorMessage = 'Erreur lors de la validation';
          this.isValidating = false;
          console.error('Erreur:', error);
        }
      });
  }

  downloadExampleFile(): void {
    const exampleData = {
      declaration_period: "122025",
      bureau_code: "0001",
      operations: [
        {
          header: {
            record_type: "E",
            bureau_identifier: "0001",
            declaration_period: "122025",
            cash_balance_counter_value: "000000000005500.000",
            number_of_entries: "00001"
          },
          detail: {
            record_type: "D",
            bureau_identifier: "0001",
            cashier_id: "CASH001",
            operation_date: "15122025000000",
            currency_amount: "00000000001500.000",
            currency_code: "978",
            currency_denominations: "",
            exchange_rate: "003.66700000",
            dinar_counter_value: "00000005500.000",
            operation_type: "A0",
            authorized_intermediary_for_sale: null,
            authorized_intermediary_for_domiciliation: null,
            sale_voucher_ia: null,
            deposit_voucher_ia: null,
            account_withdrawal_voucher: null,
            operation_nature_code_av: null,
            operation_nature_code_bp: null,
            bct_authorization_number: null,
            bct_authorization_date: null,
            mission_order_number: null,
            mission_order_date: null,
            client_identifier_type: "CIN",
            client_identifier_code: "12345678",
            client_last_name: "Dupont",
            client_first_name: "Jean",
            country_of_origin_code: "FR",
            client_nationality: "Française",
            purchase_voucher_number: null,
            customs_declaration_number: null,
            customs_declaration_date: null,
            export_authorization_number: null,
            initial_sale_voucher: null,
            initial_sale_intermediary: null,
            initial_purchase_voucher_nr: null,
            initial_purchase_intermediary_nr: null
          }
        }
      ]
    };

    const dataStr = JSON.stringify(exampleData, null, 2);
    const dataBlob = new Blob([dataStr], { type: 'application/json' });
    const url = URL.createObjectURL(dataBlob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'exemple_declaration_bct.json';
    link.click();
    URL.revokeObjectURL(url);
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
