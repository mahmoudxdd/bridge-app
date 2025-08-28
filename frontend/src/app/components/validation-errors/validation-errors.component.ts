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

          // Si aucune erreur n'est présente, charger des données d'exemple pour les tests
          if (!this.errorDetails?.errors || this.errorDetails.errors.length === 0) {
            console.log('No errors found in data, loading mock data for testing');
            this.loadMockData();
          } else {
            this.isLoading = false;
          }
        } catch (error) {
          console.error('Erreur lors du parsing des données:', error);
          this.loadMockData();
        }
      } else {
        console.log('No data parameter found, loading mock data');
        this.loadMockData();
      }
    });
  }

  private loadMockData(): void {
    console.log('Loading mock validation error data for testing');
    // Données d'exemple pour les tests avec détails enrichis
    this.errorDetails = {
      declaration: {
        period: 'Janvier 2025',
        bureau: '15',
        total_operations: 5
      },
      errors: [
        {
          field: 'details[0].operation_type',
          message: 'Type d\'opération obligatoire',
          code: 'MISSING_REQUIRED_FIELD',
          severity: 'error',
          operation_index: 0,
          line_number: 18,
          suggested_fix: 'Utilisez: A0 (achat direct), A1/A2 (achat avec intermédiaire), V0 (vente directe), V1/V2/V3 (vente avec intermédiaire)'
        },
        {
          field: 'details[0].currency_code',
          message: 'Code devise obligatoire',
          code: 'MISSING_REQUIRED_FIELD',
          severity: 'error',
          operation_index: 0,
          line_number: 15,
          suggested_fix: 'Utilisez les codes ISO: 978 (EUR), 840 (USD), 826 (GBP), etc.'
        },
        {
          field: 'details[1].currency_amount',
          message: 'Montant en devise obligatoire',
          code: 'MISSING_REQUIRED_FIELD',
          severity: 'error',
          operation_index: 1,
          line_number: 54,
          suggested_fix: 'Format requis: montant numérique positif avec 3 décimales max (ex: 1500.000)'
        },
        {
          field: 'details[1].exchange_rate',
          message: 'Taux de change obligatoire',
          code: 'MISSING_REQUIRED_FIELD',
          severity: 'error',
          operation_index: 1,
          line_number: 56,
          suggested_fix: 'Format requis: taux avec 8 décimales max (ex: 003.66700000)'
        },
        {
          field: 'details[2].client_last_name',
          message: 'Nom du client obligatoire',
          code: 'MISSING_REQUIRED_FIELD',
          severity: 'error',
          operation_index: 2,
          line_number: 88,
          suggested_fix: 'Nom de famille du client obligatoire (caractères alphabétiques)'
        },
        {
          field: 'details[0].currency_code',
          message: 'Code devise \'\' non trouvé dans le référentiel BCT',
          code: 'INVALID_CURRENCY_CODE',
          severity: 'warning',
          operation_index: 0,
          line_number: 15,
          suggested_fix: 'Vérifiez que le code devise existe dans le référentiel officiel BCT'
        }
      ],
      timestamp: new Date().toISOString()
    };
    this.isLoading = false;
  }

  // Méthode pour forcer l'affichage des vraies erreurs de validation
  private loadRealErrorsIfAvailable(): void {
    // Cette méthode sera appelée si des erreurs réelles sont disponibles
    if (this.errorDetails && this.errorDetails.errors && this.errorDetails.errors.length > 0) {
      console.log('Real validation errors are available:', this.errorDetails.errors);
      this.isLoading = false;
      return;
    }

    // Sinon, charger les données de test
    this.loadMockData();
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
    return this.errorDetails.errors.filter(error => error.severity === severity).length;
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
