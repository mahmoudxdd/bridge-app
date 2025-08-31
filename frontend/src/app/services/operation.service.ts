import { Injectable } from '@angular/core';
import { Observable, of, map, catchError, throwError } from 'rxjs';
import { Operation, BureauChange, DeclarationMensuelle, FilterCriteria, StatistiquesOperations } from '../models/operation.model';
import { HttpClient } from '@angular/common/http';

@Injectable({
  providedIn: 'root'
})
export class OperationService {

  constructor(private http: HttpClient) { }

  // État de chargement pour l'interface utilisateur
  private _isLoading = false;
  private _error: string | null = null;

  get isLoading(): boolean {
    return this._isLoading;
  }

  get error(): string | null {
    return this._error;
  }

  getOperations(filter?: FilterCriteria): Observable<Operation[]> {
    this._isLoading = true;
    this._error = null;

    // TODO: Replace with actual HTTP call to backend API
    // For now, return empty array until backend integration is complete
    return of([]).pipe(
      map(operations => {
        this._isLoading = false;
        return operations;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.message || 'Erreur de connexion';
        throw error;
      })
    );
  }

  getBureauxChange(): Observable<BureauChange[]> {
    this._isLoading = true;
    this._error = null;

    // TODO: Replace with actual HTTP call to backend API
    // For now, return empty array until backend integration is complete
    return of([]).pipe(
      map(bureaux => {
        this._isLoading = false;
        return bureaux;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.message || 'Erreur de connexion';
        throw error;
      })
    );
  }

  getStatistiques(filter?: FilterCriteria): Observable<StatistiquesOperations> {
    return this.getOperations(filter).pipe(
      map(operations => {
        const stats: StatistiquesOperations = {
          totalOperations: operations.length,
          totalMontantTND: operations.reduce((sum, op) => sum + op.montantTND, 0),
          totalMontantDevise: operations.reduce((sum, op) => sum + op.montantDevise, 0),
          repartitionParDevise: {},
          repartitionParType: { achat: 0, vente: 0 },
          evolutionMensuelle: []
        };

        // Calcul des répartitions
        operations.forEach(op => {
          stats.repartitionParDevise[op.devise] = (stats.repartitionParDevise[op.devise] || 0) + op.montantTND;
          if (['A0', 'A1', 'A2'].includes(op.type)) {
            stats.repartitionParType.achat += op.montantTND;
          } else {
            stats.repartitionParType.vente += op.montantTND;
          }
        });

        return stats;
      })
    );
  }

  // Nouvelle méthode pour déclarer toutes les opérations d'un mois
  declarerOperationsMensuelle(bureauId: string, mois: number, annee: number): Observable<{
    declaration: DeclarationMensuelle,
    operationsDeclarees: number,
    success: boolean,
    message: string
  }> {
    this._isLoading = true;
    this._error = null;

    // TODO: Replace with actual HTTP call to backend API
    return throwError(() => new Error('Service non disponible - intégration backend requise')).pipe(
      catchError(error => {
        this._isLoading = false;
        this._error = error.message || 'Erreur lors de la déclaration';
        throw error;
      })
    );
  }

  // Méthode pour vérifier le statut d'une déclaration
  getStatutDeclaration(declarationId: string): Observable<{
    statut: 'SOUMISE' | 'EN_COURS' | 'VALIDEE' | 'REJETEE',
    message: string,
    dateTraitement?: Date,
    success: boolean
  }> {
    // TODO: Replace with actual HTTP call to backend API
    return throwError(() => new Error('Service non disponible - intégration backend requise'));
  }

  genererDeclarationMensuelle(bureauChangeId: string, mois: number, annee: number): Observable<DeclarationMensuelle> {
    const filter: FilterCriteria = {
      bureauChangeId,
      mois,
      annee,
      statut: 'VALIDEE' // Seules les opérations validées peuvent être déclarées
    };

    return this.getOperations(filter).pipe(
      map(operations => {
        const declaration: DeclarationMensuelle = {
          id: `DECL-${bureauChangeId}-${annee}-${mois.toString().padStart(2, '0')}`,
          bureauChangeId,
          mois,
          annee,
          operations,
          totalAchats: operations.filter(op => ['A0', 'A1', 'A2'].includes(op.type)).reduce((sum, op) => sum + op.montantTND, 0),
          totalVentes: operations.filter(op => ['V0', 'V1', 'V2', 'V3'].includes(op.type)).reduce((sum, op) => sum + op.montantTND, 0),
          totalOperations: operations.length,
          statut: 'BROUILLON',
          dateCreation: new Date()
        };

        return declaration;
      })
    );
  }

  exporterDeclaration(declaration: DeclarationMensuelle): void {
    const csvContent = this.convertToCSV(declaration);
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', `declaration_${declaration.bureauChangeId}_${declaration.annee}_${declaration.mois}.csv`);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  private convertToCSV(declaration: DeclarationMensuelle): string {
    const headers = ['Date', 'Type', 'Devise', 'Montant Devise', 'Taux Change', 'Montant TND', 'Client', 'CIN', 'Numéro Opération'];
    const csvArray = [headers.join(',')];

    declaration.operations.forEach(op => {
      const row = [
        op.date.toLocaleDateString(),
        op.type,
        op.devise,
        op.montantDevise.toString(),
        (op.tauxChange || 0).toString(),
        op.montantTND.toString(),
        op.clientNom,
        op.clientCIN,
        op.numeroOperation
      ];
      csvArray.push(row.join(','));
    });

    return csvArray.join('\n');
  }

  // Nouvelles méthodes pour les déclarations mensuelles
  getDeclarationsMensuelles(annee: number): Observable<DeclarationMensuelle[]> {
    this._isLoading = true;
    this._error = null;

    // TODO: Replace with actual HTTP call to backend API
    return of([]).pipe(
      map(declarations => {
        this._isLoading = false;
        return declarations;
      }),
      catchError(error => {
        this._isLoading = false;
        this._error = error.message || 'Erreur lors du chargement des déclarations';
        throw error;
      })
    );
  }

  creerDeclarationMensuelle(bureauId: string, mois: number, annee: number): Observable<DeclarationMensuelle> {
    this._isLoading = true;
    this._error = null;

    // TODO: Replace with actual HTTP call to backend API
    return throwError(() => new Error('Service non disponible - intégration backend requise')).pipe(
      catchError(error => {
        this._isLoading = false;
        this._error = error.message || 'Erreur de connexion';
        throw error;
      })
    );
  }

  getOperationsForDeclaration(mois: number, annee: number): Observable<Operation[]> {
    const filter: FilterCriteria = {
      mois,
      annee
    };
    return this.getOperations(filter);
  }

  updateDeclarationOperations(declarationId: string, operations: Operation[]): Observable<DeclarationMensuelle> {
    this._isLoading = true;
    this._error = null;

    // TODO: Replace with actual HTTP call to backend API
    return throwError(() => new Error('Service non disponible - intégration backend requise')).pipe(
      catchError(error => {
        this._isLoading = false;
        this._error = error.message || 'Erreur de connexion';
        throw error;
      })
    );
  }

  soumettreDeclaration(declarationId: string): Observable<DeclarationMensuelle> {
    this._isLoading = true;
    this._error = null;

    // TODO: Replace with actual HTTP call to backend API
    return throwError(() => new Error('Service non disponible - intégration backend requise')).pipe(
      catchError(error => {
        this._isLoading = false;
        this._error = error.message || 'Erreur de connexion';
        throw error;
      })
    );
  }

  declarerOperationsSpecifiques(bureauId: string, operations: Operation[]): Observable<{
    success: boolean,
    message: string,
    operationsDeclarees: number
  }> {
    this._isLoading = true;
    this._error = null;

    // TODO: Replace with actual HTTP call to backend API
    return throwError(() => new Error('Service non disponible - intégration backend requise')).pipe(
      catchError(error => {
        this._isLoading = false;
        this._error = error.message || 'Erreur lors de la déclaration';
        throw error;
      })
    );
  }
}
