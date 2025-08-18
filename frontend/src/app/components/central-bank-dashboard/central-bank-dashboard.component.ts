import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { BureauChange, DeclarationMensuelle, Operation } from '../../models/operation.model';
import { OperationService } from '../../services/operation.service';
import { AuthService, User } from '../../services/auth.service';

interface StatistiquesBCT {
  totalBureaux: number;
  bureauxDeclares: number;
  bureauxNonDeclares: number;
  declarationsEchouees: number;
  tauxDeclaration: number;
}

interface FiltresBCT {
  ville: string;
  statut: string;
  mois: number;
  annee: number;
}

@Component({
  selector: 'app-central-bank-dashboard',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './central-bank-dashboard.component.html',
  styleUrls: ['./central-bank-dashboard.component.scss']
})
export class CentralBankDashboardComponent implements OnInit {

  // Utilisateur connecté
  currentUser: User | null = null;

  // Données
  bureauxChange: BureauChange[] = [];
  bureauxFiltres: BureauChange[] = [];
  declarations: DeclarationMensuelle[] = [];
  statistiques: StatistiquesBCT = {
    totalBureaux: 0,
    bureauxDeclares: 0,
    bureauxNonDeclares: 0,
    declarationsEchouees: 0,
    tauxDeclaration: 0
  };

  // Filtres
  filtres: FiltresBCT = {
    ville: '',
    statut: '',
    mois: new Date().getMonth() + 1,
    annee: new Date().getFullYear()
  };

  // Options pour les filtres
  villesOptions: string[] = [];
  statutOptions = ['ACTIF', 'INACTIF', 'SUSPENDU'];
  moisOptions = [
    { value: 1, label: 'Janvier' },
    { value: 2, label: 'Février' },
    { value: 3, label: 'Mars' },
    { value: 4, label: 'Avril' },
    { value: 5, label: 'Mai' },
    { value: 6, label: 'Juin' },
    { value: 7, label: 'Juillet' },
    { value: 8, label: 'Août' },
    { value: 9, label: 'Septembre' },
    { value: 10, label: 'Octobre' },
    { value: 11, label: 'Novembre' },
    { value: 12, label: 'Décembre' }
  ];


  // États
  isLoading = false;
  errorMessage = '';

  // Popup des détails
  showDetailsPopup = false;
  bureauSelectionne: BureauChange | null = null;
  operationsBureau: Operation[] = [];
  declarationsBureau: DeclarationMensuelle[] = [];
  declarationSelectionnee: DeclarationMensuelle | null = null;

  constructor(
    private operationService: OperationService,
    private authService: AuthService,
    private router: Router
  ) {
  }

  ngOnInit(): void {
    // Récupérer l'utilisateur connecté
    this.authService.currentUser$.subscribe(user => {
      this.currentUser = user;
    });

    this.loadBureauxChange();
    this.loadDeclarations();
  }

  // Méthode pour se déconnecter
  logout(): void {
    this.authService.logout();
  }

  // Méthode pour obtenir le nom d'affichage de l'utilisateur
  get userDisplayName(): string {
    return this.currentUser?.fullName || this.currentUser?.username || 'Utilisateur';
  }

  // Méthode pour obtenir le nom du bureau
  get bureauName(): string {
    return this.currentUser?.bureau?.name || 'Bureau non défini';
  }

  loadBureauxChange(): void {
    this.isLoading = true;
    this.operationService.getBureauxChange().subscribe({
      next: (bureaux) => {
        this.bureauxChange = bureaux;
        this.bureauxFiltres = [...bureaux];
        this.extractVilles();
        this.calculerStatistiques();
        this.isLoading = false;
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors du chargement des bureaux de change';
        this.isLoading = false;
        console.error('Erreur:', error);
      }
    });
  }

  loadDeclarations(): void {
    // Simuler le chargement des déclarations
    // En réalité, cela viendrait d'un service API
    this.declarations = this.generateFakeDeclarations();
    this.calculerStatistiques();
  }

  extractVilles(): void {
    const villes = [...new Set(this.bureauxChange.map(bureau => bureau.ville))];
    this.villesOptions = villes.sort();
  }

  calculerStatistiques(): void {
    const totalBureaux = this.bureauxChange.length;
    
    // Simuler les statistiques de déclaration pour le mois/année sélectionnés
    const bureauxAvecDeclaration = this.getBureauxAvecDeclaration();
    const bureauxDeclares = bureauxAvecDeclaration.filter(b => b.aDeclare).length;
    const declarationsEchouees = bureauxAvecDeclaration.filter(b => b.declarationEchouee).length;
    
    this.statistiques = {
      totalBureaux,
      bureauxDeclares,
      bureauxNonDeclares: totalBureaux - bureauxDeclares,
      declarationsEchouees,
      tauxDeclaration: totalBureaux > 0 ? Math.round((bureauxDeclares / totalBureaux) * 100) : 0
    };
  }

  getBureauxAvecDeclaration(): any[] {
    // Simuler l'état des déclarations pour chaque bureau
    return this.bureauxChange.map(bureau => ({
      ...bureau,
      aDeclare: Math.random() > 0.3, // 70% ont déclaré
      declarationEchouee: Math.random() > 0.9 // 10% ont échoué
    }));
  }

  generateFakeDeclarations(): DeclarationMensuelle[] {
    // Générer des déclarations fictives pour la démonstration
    const currentYear = new Date().getFullYear();
    return this.bureauxChange.map(bureau => ({
      id: `DECL-${bureau.id}-${this.filtres.mois}-${currentYear}`,
      bureauChangeId: bureau.id,
      mois: this.filtres.mois,
      annee: currentYear,
      operations: [],
      totalAchats: Math.random() * 100000,
      totalVentes: Math.random() * 100000,
      totalOperations: Math.floor(Math.random() * 50),
      statut: ['SOUMISE', 'VALIDEE', 'REJETEE'][Math.floor(Math.random() * 3)] as any,
      dateCreation: new Date(),
      dateSoumission: Math.random() > 0.5 ? new Date() : undefined,
      dateValidation: Math.random() > 0.7 ? new Date() : undefined
    }));
  }

  appliquerFiltres(): void {
    this.bureauxFiltres = this.bureauxChange.filter(bureau => {
      let inclure = true;

      if (this.filtres.ville && bureau.ville !== this.filtres.ville) {
        inclure = false;
      }

      if (this.filtres.statut && bureau.statut !== this.filtres.statut) {
        inclure = false;
      }

      return inclure;
    });
  }

  reinitialiserFiltres(): void {
    this.filtres = {
      ville: '',
      statut: '',
      mois: new Date().getMonth() + 1,
      annee: new Date().getFullYear()
    };
    this.bureauxFiltres = [...this.bureauxChange];
    this.calculerStatistiques();
  }

  onFiltreChange(): void {
    this.appliquerFiltres();
    this.calculerStatistiques();
  }

  getStatutDeclaration(bureauId: string): string {
    const declaration = this.declarations.find(d =>
      d.bureauChangeId === bureauId &&
      d.mois === this.filtres.mois
    );

    if (!declaration) return 'NON_DECLAREE';

    switch (declaration.statut) {
      case 'VALIDEE': return 'DECLAREE';
      case 'REJETEE': return 'ECHOUEE';
      case 'SOUMISE': return 'EN_ATTENTE';
      default: return 'NON_DECLAREE';
    }
  }

  getStatutDeclarationClass(bureauId: string): string {
    const statut = this.getStatutDeclaration(bureauId);
    switch (statut) {
      case 'DECLAREE': return 'statut-declaree';
      case 'ECHOUEE': return 'statut-echouee';
      case 'EN_ATTENTE': return 'statut-attente';
      default: return 'statut-non-declaree';
    }
  }

  exporterDonnees(): void {
    // Logique d'export des données
    console.log('Export des données des bureaux de change');
  }

  voirDetailsBureau(bureau: BureauChange): void {
    // Logique pour voir les détails d'un bureau
    console.log('Voir détails du bureau:', bureau);
  }

  voirOperationsBureau(bureau: BureauChange): void {
    // Logique pour voir les opérations d'un bureau
    console.log('Voir opérations du bureau:', bureau);
  }

  getOperationsCount(bureauId: string): number {
    const declaration = this.declarations.find(d =>
      d.bureauChangeId === bureauId &&
      d.mois === this.filtres.mois
    );
    return declaration ? declaration.totalOperations : Math.floor(Math.random() * 50);
  }

  getMontantTotal(bureauId: string): number {
    const declaration = this.declarations.find(d =>
      d.bureauChangeId === bureauId &&
      d.mois === this.filtres.mois
    );
    return declaration ? (declaration.totalAchats + declaration.totalVentes) : Math.random() * 200000;
  }

  filtrerParStatut(statut: string): void {
    switch (statut) {
      case 'TOUS':
        this.filtres.statut = '';
        break;
      case 'DECLAREE':
        // Filtrer pour afficher seulement les bureaux qui ont déclaré
        this.bureauxFiltres = this.bureauxChange.filter(bureau => {
          const declaration = this.declarations.find(d =>
            d.bureauChangeId === bureau.id &&
            d.mois === this.filtres.mois
          );
          return declaration && declaration.statut === 'VALIDEE';
        });
        return;
      case 'NON_DECLAREE':
        // Filtrer pour afficher seulement les bureaux qui n'ont pas déclaré
        this.bureauxFiltres = this.bureauxChange.filter(bureau => {
          const declaration = this.declarations.find(d =>
            d.bureauChangeId === bureau.id &&
            d.mois === this.filtres.mois
          );
          return !declaration;
        });
        return;
      case 'ECHOUEE':
        // Filtrer pour afficher seulement les bureaux avec déclarations échouées
        this.bureauxFiltres = this.bureauxChange.filter(bureau => {
          const declaration = this.declarations.find(d =>
            d.bureauChangeId === bureau.id &&
            d.mois === this.filtres.mois
          );
          return declaration && declaration.statut === 'REJETEE';
        });
        return;
    }
    this.appliquerFiltres();
  }

  // Méthodes pour le popup des détails
  ouvrirPopupDetails(bureau: BureauChange): void {
    this.bureauSelectionne = bureau;
    this.showDetailsPopup = true;
    this.chargerDeclarationsBureau(bureau.id);
  }

  fermerPopupDetails(): void {
    this.showDetailsPopup = false;
    this.bureauSelectionne = null;
    this.operationsBureau = [];
    this.declarationsBureau = [];
    this.declarationSelectionnee = null;
  }

  chargerOperationsBureau(bureauId: string): void {
    // Simuler le chargement des opérations pour ce bureau
    // En réalité, cela viendrait d'un service API
    this.operationService.getOperationsForDeclaration(this.filtres.mois, new Date().getFullYear()).subscribe({
      next: (operations: Operation[]) => {
        // Filtrer les opérations pour ce bureau spécifique
        this.operationsBureau = operations.filter(op => op.bureauChangeId === bureauId);
      },
      error: (error: any) => {
        console.error('Erreur lors du chargement des opérations:', error);
        this.operationsBureau = [];
      }
    });
  }

  // Méthodes pour les statistiques des opérations dans le popup
  getOperationsAchat(): number {
    return this.operationsBureau.filter(op => op.type === 'ACHAT').length;
  }

  getOperationsVente(): number {
    return this.operationsBureau.filter(op => op.type === 'VENTE').length;
  }

  // Méthodes pour charger les déclarations du bureau
  chargerDeclarationsBureau(bureauId: string): void {
    // Filtrer les déclarations pour ce bureau spécifique
    this.declarationsBureau = this.declarations.filter(d => d.bureauChangeId === bureauId);
    // Trier par date (plus récent en premier)
    this.declarationsBureau.sort((a, b) => {
      if (a.annee !== b.annee) return b.annee - a.annee;
      return b.mois - a.mois;
    });
  }

  // Méthodes pour afficher les opérations d'une déclaration
  voirOperationsDeclaration(declaration: DeclarationMensuelle): void {
    this.declarationSelectionnee = declaration;
    this.chargerOperationsDeclaration(declaration);
  }

  chargerOperationsDeclaration(declaration: DeclarationMensuelle): void {
    this.operationService.getOperationsForDeclaration(declaration.mois, declaration.annee).subscribe({
      next: (operations: Operation[]) => {
        // Filtrer les opérations pour ce bureau et cette période
        this.operationsBureau = operations.filter(op =>
          op.bureauChangeId === declaration.bureauChangeId
        );
      },
      error: (error: any) => {
        console.error('Erreur lors du chargement des opérations:', error);
        this.operationsBureau = [];
      }
    });
  }

  // Méthodes utilitaires
  getMoisLabel(mois: number): string {
    const moisOption = this.moisOptions.find(m => m.value === mois);
    return moisOption ? moisOption.label : mois.toString();
  }

  getStatutDeclarationLabel(statut: string): string {
    const labels: { [key: string]: string } = {
      'BROUILLON': 'Brouillon',
      'SOUMISE': 'Soumise',
      'VALIDEE': 'Validée',
      'REJETEE': 'Rejetée'
    };
    return labels[statut] || statut;
  }
}
