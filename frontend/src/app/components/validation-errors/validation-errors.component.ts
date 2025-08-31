import { Component, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { CommonModule } from '@angular/common';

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

interface ValidationErrorDetails {
  declaration: {
    period: string;
    bureau: string;
    total_operations: number;
  };
  errors: ValidationError[];
  warnings?: ValidationError[];
  timestamp: string;
}

@Component({
  selector: 'app-validation-errors',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './validation-errors.component.html',
  styleUrls: ['./validation-errors.component.scss']
})
export class ValidationErrorsComponent implements OnInit {
  errorDetails: ValidationErrorDetails | null = null;
  isLoading = true;

  constructor(
    private route: ActivatedRoute,
    private router: Router
  ) {}

  ngOnInit(): void {
    // Récupérer les paramètres de la route ou les données passées
    this.route.queryParams.subscribe(params => {
      if (params['data']) {
        try {
          this.errorDetails = JSON.parse(decodeURIComponent(params['data']));
          console.log('Validation errors data received:', this.errorDetails);
          console.log('Number of errors:', this.errorDetails?.errors?.length || 0);

          // Si aucune erreur n'est présente
          if (!this.errorDetails?.errors || this.errorDetails.errors.length === 0) {
            console.log('No errors found in data');
          }
          this.isLoading = false;
        } catch (error) {
          console.error('Erreur lors du parsing des données:', error);
          this.isLoading = false;
        }
      } else {
        console.log('No data parameter found');
        this.isLoading = false;
      }
    });
  }





  retournerAuxDeclarations(): void {
    this.router.navigate(['/api-declarations']);
  }

  exporterErreurs(): void {
    if (!this.errorDetails) return;

    const dataStr = JSON.stringify(this.errorDetails, null, 2);
    const dataBlob = new Blob([dataStr], { type: 'application/json' });
    const url = URL.createObjectURL(dataBlob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `erreurs_validation_${this.errorDetails.declaration.period.replace(' ', '_')}.json`;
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
        return 'error-severity';
      case 'warning':
        return 'warning-severity';
      default:
        return 'info-severity';
    }
  }

  getErrorCount(severity: string): number {
    if (!this.errorDetails) return 0;
    const errors = this.errorDetails.errors.filter(error => error.severity === severity).length;
    const warnings = (this.errorDetails.warnings || []).filter(warning => warning.severity === severity).length;
    return errors + warnings;
  }

  getTotalErrorsAndWarnings(): number {
    if (!this.errorDetails) return 0;
    return (this.errorDetails.errors?.length || 0) + (this.errorDetails.warnings?.length || 0);
  }

  getAllErrorsAndWarnings(): ValidationError[] {
    if (!this.errorDetails) return [];
    const allErrors = [...(this.errorDetails.errors || [])];
    if (this.errorDetails.warnings) {
      allErrors.push(...this.errorDetails.warnings.map(w => ({ ...w, severity: w.severity || 'warning' })));
    }
    return allErrors.sort((a, b) => {
      // Sort by operation index first, then by severity (errors before warnings)
      if (a.operation_index !== b.operation_index) {
        return (a.operation_index || 0) - (b.operation_index || 0);
      }
      if (a.severity === 'error' && b.severity === 'warning') return -1;
      if (a.severity === 'warning' && b.severity === 'error') return 1;
      return 0;
    });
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

  exportDetailedErrorReport(): void {
    if (!this.errorDetails) return;

    const report = {
      file_name: 'declaration_invalide',
      validation_date: new Date().toISOString(),
      summary: {
        total_errors: this.getErrorCount('error'),
        total_warnings: this.getErrorCount('warning'),
        total_operations: this.errorDetails.declaration.total_operations,
        is_valid: false
      },
      errors: this.errorDetails.errors.map((error, index) => ({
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
      }))
    };

    const dataStr = JSON.stringify(report, null, 2);
    const dataBlob = new Blob([dataStr], { type: 'application/json' });
    const url = URL.createObjectURL(dataBlob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `rapport_erreurs_detaille_${this.errorDetails.declaration.period.replace(' ', '_')}_${new Date().toISOString().split('T')[0]}.json`;
    link.click();
    URL.revokeObjectURL(url);
  }
}
