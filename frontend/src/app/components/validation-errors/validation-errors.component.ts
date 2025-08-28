import { Component, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { CommonModule } from '@angular/common';

interface ValidationError {
  field?: string;
  message: string;
  code?: string;
  severity?: 'error' | 'warning';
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
          this.isLoading = false;
        } catch (error) {
          console.error('Erreur lors du parsing des données:', error);
          this.loadMockData();
        }
      } else {
        this.loadMockData();
      }
    });
  }

  private loadMockData(): void {
    // Données d'exemple pour les tests
    this.errorDetails = {
      declaration: {
        period: 'Mars 2025',
        bureau: '15',
        total_operations: 3
      },
      errors: [
        {
          field: 'operation_nature_code_av',
          message: 'Code nature AV manquant pour l\'opération du 28/03/2025',
          code: 'MISSING_NATURE_CODE',
          severity: 'error'
        },
        {
          field: 'client_nationality',
          message: 'Nationalité client non renseignée pour l\'opération du 18/03/2025',
          code: 'MISSING_NATIONALITY',
          severity: 'error'
        },
        {
          field: 'currency_denominations',
          message: 'Coupures non spécifiées pour les opérations en espèces',
          code: 'MISSING_DENOMINATIONS',
          severity: 'warning'
        },
        {
          field: 'exchange_rate',
          message: 'Taux de change semble anormalement élevé (vérification recommandée)',
          code: 'SUSPICIOUS_RATE',
          severity: 'warning'
        }
      ],
      timestamp: new Date().toISOString()
    };
    this.isLoading = false;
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
}
