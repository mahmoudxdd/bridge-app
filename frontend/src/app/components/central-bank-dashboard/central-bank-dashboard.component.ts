import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { BureauChange, DeclarationMensuelle, Operation } from '../../models/operation.model';
import { OperationService } from '../../services/operation.service';
import { AuthService, User } from '../../services/auth.service';
import { MonthlyDeclarationsService, MonthlyDeclaration, Bureau, Operation as ApiOperation, CentralBankDashboardResponse, BureauStatistics, BureauOperationDetail } from '../../services/monthly-declarations.service';
import { forkJoin } from 'rxjs';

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

  // For operations popup month filter
  months = [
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

  // Nouvelles propriétés pour les déclarations API
  allBureauxDeclarations: {bureau: Bureau, declarations: MonthlyDeclaration[]}[] = [];
  filteredDeclarations: {bureau: Bureau, declarations: MonthlyDeclaration[]}[] = [];
  selectedOperations: ApiOperation[] = [];
  showOperationsModal = false;
  selectedDeclarationInfo = '';
  isLoadingDeclarations = false;
  declarationsError = '';

  // Nouvelles propriétés pour le dashboard central
  centralBankData: CentralBankDashboardResponse | null = null;
  dashboardBureaux: any[] = [];
  selectedBureauOperations: BureauOperationDetail[] = [];
  showBureauDetailsModal = false;
  selectedBureauInfo: any = null;

  // Propriétés pour le popup des opérations
  showOperationsPopup = false;
  selectedMonth = new Date().getMonth() + 1;
  selectedYear = new Date().getFullYear();
  operationsForBureau: ApiOperation[] = [];
  filteredOperations: ApiOperation[] = [];

  constructor(
    private operationService: OperationService,
    private authService: AuthService,
    private router: Router,
    private monthlyDeclarationsService: MonthlyDeclarationsService
  ) {
  }

  ngOnInit(): void {
    // Récupérer l'utilisateur connecté
    this.authService.currentUser$.subscribe(user => {
      this.currentUser = user;
    });

    // Load the central bank dashboard with all bureaux data
    this.loadCentralBankDashboard();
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
    // TODO: Replace with actual HTTP call to backend API
    // For now, initialize with empty array until backend integration is complete
    this.declarations = [];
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
    this.loadCentralBankDashboard();
    this.appliquerFiltres();
    this.calculerStatistiques();
  }

  getStatutDeclaration(bureauId: string): string {
    const bureau = this.bureauxChange.find(b => b.id === bureauId);
    if (!bureau) return 'NON_DECLAREE';

    // Use the declaration status from the API response
    const declarationStatus = (bureau as any).declarationStatus;
    return declarationStatus === 'DECLAREE' ? 'DECLAREE' : 'NON_DECLAREE';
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
    const bureau = this.bureauxChange.find(b => b.id === bureauId);
    if (!bureau) return 0;

    // Use the operations count from the API response
    return (bureau as any).operationsCount || 0;
  }

  getMontantTotal(bureauId: string): number {
    const bureau = this.bureauxChange.find(b => b.id === bureauId);
    if (!bureau) return 0;

    // Use the total amount from the API response
    return (bureau as any).totalAmount || 0;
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
          return declaration && declaration.statut === 'ACCEPTEE';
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
    return this.operationsBureau.filter(op => ['A0', 'A1', 'A2'].includes(op.type)).length;
  }

  getOperationsVente(): number {
    return this.operationsBureau.filter(op => ['V0', 'V1', 'V2', 'V3'].includes(op.type)).length;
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
      'ACCEPTEE': 'Acceptée',
      'REJETEE': 'Rejetée'
    };
    return labels[statut] || statut;
  }

  /**
   * Charge les déclarations mensuelles de tous les bureaux depuis l'API
   */
  loadCentralBankDashboard(): void {
    this.isLoadingDeclarations = true;
    this.declarationsError = '';

    const month = this.filtres.mois && this.filtres.mois !== 0 ? this.filtres.mois : new Date().getMonth() + 1;
    const year = this.filtres.annee || new Date().getFullYear();

    // Use the new API endpoint for all bureaux declarations
    this.monthlyDeclarationsService.getAllBureauxDeclarationsForMonth(month, year).subscribe({
      next: (response) => {
        if (response && response.success) {
          // Transform the response to the table format
          this.bureauxChange = response.data.map((bureau: any) => ({
            id: bureau.id.toString(),
            nom: bureau.name,
            adresse: bureau.address || '',
            ville: bureau.city || '',
            codePostal: '',
            telephone: bureau.phone || '',
            email: bureau.email || '',
            numeroLicence: bureau.license_number || '',
            responsable: bureau.manager_name || 'Non défini',
            statut: bureau.status || (bureau.is_active ? 'ACTIF' : 'INACTIF'),
            dateCreation: new Date(),
            declarationStatus: bureau.declaration_status || 'NON_DECLAREE',
            operationsCount: bureau.operations_count || 0,
            totalAmount: bureau.total_amount || 0
          }));

          this.bureauxFiltres = [...this.bureauxChange];
          this.extractVilles();
          this.calculerStatistiques();

          // Store summary data
          this.centralBankData = {
            success: true,
            data: response.data || [],
            filters: { month: month.toString(), year: year.toString() },
            summary: response.summary || { total_bureaux: 0, total_operations_all: 0, total_montant_all: 0 }
          };
        } else {
          this.declarationsError = response?.message || 'Erreur lors du chargement des données';
        }
        this.isLoadingDeclarations = false;
      },
      error: (error) => {
        console.error('Erreur lors du chargement du dashboard central:', error);
        this.declarationsError = 'Erreur lors du chargement des données';
        this.isLoadingDeclarations = false;
      }
    });
  }

  updateBureauxChangeFromDashboard(): void {
    if (!this.centralBankData) return;

    // Mettre à jour les bureaux existants avec les données du dashboard
    this.bureauxChange = this.centralBankData.data.map(item => ({
      id: item.bureau.id.toString(),
      nom: item.bureau.name,
      adresse: item.bureau.address || '',
      ville: item.bureau.city || '',
      codePostal: '',
      telephone: item.bureau.phone || '',
      email: item.bureau.email || '',
      numeroLicence: item.bureau.license_number || '',
      responsable: item.bureau.manager_name || 'Non défini',
      statut: item.bureau.is_active ? 'ACTIF' : 'INACTIF',
      dateCreation: new Date(item.bureau.created_at || new Date())
    }));

    this.bureauxFiltres = [...this.bureauxChange];
    this.extractVilles();
    this.calculerStatistiques();
  }

  openBureauDetails(bureauData: any): void {
    this.selectedBureauInfo = bureauData;
    this.selectedBureauOperations = bureauData.operations;
    this.showBureauDetailsModal = true;
  }

  closeBureauDetailsModal(): void {
    this.showBureauDetailsModal = false;
    this.selectedBureauInfo = null;
    this.selectedBureauOperations = [];
  }

  loadAllBureauxDeclarations(): void {
    this.isLoadingDeclarations = true;
    this.declarationsError = '';

    // Utiliser la nouvelle API qui récupère tout en une fois
    const month = this.filtres.mois && this.filtres.mois !== 0 ? this.filtres.mois.toString() : undefined;
    const year = this.filtres.annee ? this.filtres.annee.toString() : new Date().getFullYear().toString();

    this.monthlyDeclarationsService.getAllBureauxDeclarations(month, year).subscribe({
      next: (response) => {
        if (response.success) {
          this.allBureauxDeclarations = response.data;
          this.applyDeclarationsFilters();
          this.calculerStatistiques();
        } else {
          this.declarationsError = response.message || 'Erreur lors du chargement des déclarations';
          this.loadDemoDeclarations(); // Fallback to demo data
        }
        this.isLoadingDeclarations = false;
      },
      error: (error) => {
        console.error('Erreur lors du chargement des déclarations:', error);
        this.declarationsError = 'API backend non disponible. Affichage des données de démonstration.';
        this.loadDemoDeclarations();
        this.isLoadingDeclarations = false;
      }
    });
  }

  /**
   * Charge les déclarations pour les bureaux existants
   */
  private loadDeclarationsForBureaux(): void {
    // Convertir les bureaux existants au format attendu
    this.allBureauxDeclarations = this.bureauxChange.map(bureau => ({
      bureau: {
        id: bureau.id, // Garder comme string
        code: bureau.numeroLicence || `BC${bureau.id.toString().padStart(3, '0')}`,
        name: bureau.nom
      },
      declarations: []
    }));

    // Charger les déclarations pour chaque bureau
    const declarationRequests = this.allBureauxDeclarations.map(bureauData =>
      this.monthlyDeclarationsService.getMonthlyDeclarations(bureauData.bureau.id)
    );

    if (declarationRequests.length > 0) {
      forkJoin(declarationRequests).subscribe({
        next: (responses) => {
          responses.forEach((response, index) => {
            if (response.success) {
              this.allBureauxDeclarations[index].declarations = response.data;
            }
          });
          this.applyDeclarationsFilters();
          this.calculerStatistiques();
          this.isLoadingDeclarations = false;
        },
        error: (error) => {
          console.error('Erreur lors du chargement des déclarations:', error);
          this.declarationsError = 'API backend non disponible. Affichage des données de démonstration.';
          this.loadDemoDeclarations();
          this.isLoadingDeclarations = false;
        }
      });
    } else {
      this.isLoadingDeclarations = false;
    }
  }

  /**
   * Gère les changements de filtres
   */
  onFilterChange(): void {
    this.loadCentralBankDashboard();
    this.loadAllBureauxDeclarations();
  }

  /**
   * Applique les filtres aux déclarations
   */
  applyDeclarationsFilters(): void {
    this.filteredDeclarations = this.allBureauxDeclarations.filter(bureauData => {
      // Filtrer par ville si spécifié
      if (this.filtres.ville && !bureauData.bureau.name.toLowerCase().includes(this.filtres.ville.toLowerCase())) {
        return false;
      }

      // Filtrer par statut si spécifié
      if (this.filtres.statut && this.filtres.statut !== 'TOUS') {
        const hasMatchingStatus = bureauData.declarations.some(d => d.status === this.filtres.statut);
        if (!hasMatchingStatus) {
          return false;
        }
      }

      return true;
    });
  }

  /**
   * Ouvre le modal avec les opérations d'une déclaration
   */
  showOperations(bureau: Bureau, declaration: MonthlyDeclaration): void {
    this.selectedOperations = declaration.operations;
    this.selectedDeclarationInfo = `${bureau.name} - ${declaration.month_name} ${declaration.year}`;
    this.showOperationsModal = true;
  }

  /**
   * Ferme le modal des opérations
   */
  closeOperationsModal(): void {
    this.showOperationsModal = false;
    this.selectedOperations = [];
    this.selectedDeclarationInfo = '';
  }

  /**
   * Rafraîchit les données
   */
  refreshDeclarations(): void {
    this.loadAllBureauxDeclarations();
  }

  /**
   * Gère le changement de filtre de mois
   */
  onMonthFilterChange(): void {
    this.loadCentralBankDashboard();
  }

  /**
   * Gère le changement de filtre d'année
   */
  onYearFilterChange(): void {
    this.loadCentralBankDashboard();
  }

  /**
   * Obtient la liste des mois pour le sélecteur
   */
  getMonthOptions(): Array<{value: string, label: string}> {
    return [
      { value: 'TOUS', label: 'Tous les mois' },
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
   * Obtient la liste des années pour le sélecteur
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
   * Charge des données de démonstration quand l'API n'est pas disponible
   */
  private loadDemoDeclarations(): void {
    // Créer des données de démonstration basées sur les bureaux existants
    this.allBureauxDeclarations = this.bureauxChange.slice(0, 3).map((bureau, index) => {
      const operationsJanvier = this.generateDemoOperations(15 + index * 5, bureau.nom, 1, 2025);
      const operationsDecembre = this.generateDemoOperations(12 + index * 3, bureau.nom, 12, 2024);

      return {
        bureau: {
          id: bureau.id, // Garder comme string
          code: bureau.numeroLicence || `BC${bureau.id.toString().padStart(3, '0')}`,
          name: bureau.nom
        },
        declarations: [
          {
            year: 2025,
            month: 1,
            month_name: 'Janvier',
            total_operations: operationsJanvier.length,
            total_achats: operationsJanvier.filter(op => op.type_label.includes('Achat')).length,
            total_ventes: operationsJanvier.filter(op => op.type_label.includes('Vente')).length,
            total_amount_achats: operationsJanvier
              .filter(op => op.type_label.includes('Achat'))
              .reduce((sum, op) => sum + (op.dinar_counter_value || 0), 0),
            total_amount_ventes: operationsJanvier
              .filter(op => op.type_label.includes('Vente'))
              .reduce((sum, op) => sum + (op.dinar_counter_value || 0), 0),
            status: index === 0 ? 'ACCEPTEE' : index === 1 ? 'SOUMISE' : 'BROUILLON',
            date_creation: '2025-01-01',
            date_submission: index === 0 ? '2025-01-15' : undefined,
            operations: operationsJanvier
          },
          {
            year: 2024,
            month: 12,
            month_name: 'Décembre',
            total_operations: operationsDecembre.length,
            total_achats: operationsDecembre.filter(op => op.type_label.includes('Achat')).length,
            total_ventes: operationsDecembre.filter(op => op.type_label.includes('Vente')).length,
            total_amount_achats: operationsDecembre
              .filter(op => op.type_label.includes('Achat'))
              .reduce((sum, op) => sum + (op.dinar_counter_value || 0), 0),
            total_amount_ventes: operationsDecembre
              .filter(op => op.type_label.includes('Vente'))
              .reduce((sum, op) => sum + (op.dinar_counter_value || 0), 0),
            status: 'ACCEPTEE',
            date_creation: '2024-12-01',
            date_submission: '2024-12-15',
            operations: operationsDecembre
          }
        ]
      };
    });

    this.applyDeclarationsFilters();
    this.calculerStatistiques();
  }

  /**
   * Génère des opérations de démonstration
   */
  private generateDemoOperations(count: number, bureauName: string, month: number, year: number): ApiOperation[] {
    const operations: ApiOperation[] = [];
    const currencies = [
      { name: 'Euro', code: '978', rate: 3.667 },
      { name: 'Dollar US', code: '840', rate: 3.345 },
      { name: 'Livre Sterling', code: '826', rate: 4.123 },
      { name: 'Yen Japonais', code: '392', rate: 0.0234 },
      { name: 'Franc Suisse', code: '756', rate: 3.789 }
    ];

    const typeOperations = [
      { label: 'Achat direct', isAchat: true },
      { label: 'Vente directe', isAchat: false },
      { label: 'Achat au comptant', isAchat: true },
      { label: 'Vente au comptant', isAchat: false },
      { label: 'Achat à terme', isAchat: true },
      { label: 'Vente à terme', isAchat: false }
    ];

    const clients = [
      { name: 'Jean Dupont', id: '12345678' },
      { name: 'Marie Martin', id: '23456789' },
      { name: 'Ahmed Ben Ali', id: '34567890' },
      { name: 'Fatma Trabelsi', id: '45678901' },
      { name: 'Mohamed Sassi', id: '56789012' },
      { name: 'Leila Gharbi', id: '67890123' },
      { name: 'Karim Bouaziz', id: '78901234' },
      { name: 'Sonia Mejri', id: '89012345' }
    ];

    for (let i = 0; i < count; i++) {
      const currency = currencies[i % currencies.length];
      const typeOp = typeOperations[i % typeOperations.length];
      const client = clients[i % clients.length];
      const day = Math.floor(Math.random() * 28) + 1;
      const hour = Math.floor(Math.random() * 8) + 9; // 9h à 16h
      const minute = Math.floor(Math.random() * 60);

      const currencyAmount = 500 + Math.random() * 10000; // Entre 500 et 10500
      const exchangeRate = currency.rate * (0.95 + Math.random() * 0.1); // Variation de ±5%
      const dinarCounterValue = currencyAmount * exchangeRate;

      operations.push({
        id: `OP-${year}${month.toString().padStart(2, '0')}${(i + 1).toString().padStart(3, '0')}`,
        date: new Date(year, month - 1, day, hour, minute).toISOString(),
        operation_number: `OP${year}${month.toString().padStart(2, '0')}${(i + 1).toString().padStart(4, '0')}`,
        type_label: typeOp.label,
        currency_name: currency.name,
        currency_code: currency.code,
        currency_amount: Math.round(currencyAmount * 1000) / 1000, // 3 décimales
        exchange_rate: Math.round(exchangeRate * 100000) / 100000, // 5 décimales
        dinar_counter_value: Math.round(dinarCounterValue * 1000) / 1000, // 3 décimales
        client_name: client.name,
        client_identifier_code: client.id,
        status: Math.random() > 0.1 ? 'ACCEPTEE' : Math.random() > 0.5 ? 'EN_ATTENTE' : 'DECLAREE',
        bureau: {
          id: '1',
          code: 'BC001',
          name: bureauName
        }
      });
    }

    // Trier par date
    operations.sort((a, b) => new Date(a.date).getTime() - new Date(b.date).getTime());

    return operations;
  }

  // Méthodes pour le popup des opérations
  openOperationsPopup(bureau: any): void {
    // Handle both old format (from bureauxChange) and new format (from API)
    this.selectedBureauInfo = {
      bureau: {
        id: bureau.id || bureau.bureau?.id,
        name: bureau.nom || bureau.name || bureau.bureau?.name,
        code: bureau.numeroLicence || bureau.code || bureau.bureau?.code
      }
    };
    this.selectedMonth = this.filtres.mois || new Date().getMonth() + 1;
    this.selectedYear = this.filtres.annee || new Date().getFullYear();
    this.showOperationsPopup = true;
    this.loadOperationsForBureau();
  }

  closeOperationsPopup(): void {
    this.showOperationsPopup = false;
    this.selectedBureauInfo = null;
    this.operationsForBureau = [];
    this.filteredOperations = [];
  }

  onMonthChange(): void {
    this.loadOperationsForBureau();
  }

  loadOperationsForBureau(): void {
    if (!this.selectedBureauInfo) return;

    this.isLoading = true;

    // Use the real API to get operations for the bureau
    const bureauId = this.selectedBureauInfo.bureau?.id || this.selectedBureauInfo.id;

    this.monthlyDeclarationsService.getBureauOperations({
      month: this.selectedMonth,
      year: this.selectedYear,
      bureau_id: parseInt(bureauId.toString()),
      limit: 50,
      offset: 0
    }).subscribe({
      next: (response) => {
        if (response && response.success) {
          this.operationsForBureau = response.data || [];
          this.filteredOperations = [...this.operationsForBureau];
        } else {
          console.error('Erreur API:', response?.message);
          // Fallback to mock data if API fails
          this.operationsForBureau = this.generateOperationsForBureau(
            this.selectedBureauInfo.bureau?.name || this.selectedBureauInfo.name,
            this.selectedMonth,
            this.selectedYear
          );
          this.filteredOperations = [...this.operationsForBureau];
        }
        this.isLoading = false;
      },
      error: (error) => {
        console.error('Erreur lors du chargement des opérations:', error);
        // Fallback to mock data if API fails
        this.operationsForBureau = this.generateOperationsForBureau(
          this.selectedBureauInfo.bureau?.name || this.selectedBureauInfo.name,
          this.selectedMonth,
          this.selectedYear
        );
        this.filteredOperations = [...this.operationsForBureau];
        this.isLoading = false;
      }
    });
  }

  generateOperationsForBureau(bureauName: string, month: number, year: number): ApiOperation[] {
    const operations: ApiOperation[] = [];
    const numOperations = Math.floor(Math.random() * 50) + 10; // 10-60 opérations

    const currencies = [
      { code: 'EUR', name: 'Euro', rate: 3.3 },
      { code: 'USD', name: 'Dollar US', rate: 3.1 },
      { code: 'GBP', name: 'Livre Sterling', rate: 3.8 },
      { code: 'CHF', name: 'Franc Suisse', rate: 3.4 },
      { code: 'CAD', name: 'Dollar Canadien', rate: 2.3 }
    ];

    const operationTypes = [
      { label: 'Vente de devises' },
      { label: 'Achat de devises' },
      { label: 'Transfert international' },
      { label: 'Change manuel' }
    ];

    const clients = [
      { name: 'Ahmed Ben Ali', id: '12345678' },
      { name: 'Fatma Trabelsi', id: '87654321' },
      { name: 'Mohamed Gharbi', id: '11223344' },
      { name: 'Leila Mansouri', id: '44332211' },
      { name: 'Karim Bouazizi', id: '55667788' }
    ];

    for (let i = 0; i < numOperations; i++) {
      const currency = currencies[Math.floor(Math.random() * currencies.length)];
      const typeOp = operationTypes[Math.floor(Math.random() * operationTypes.length)];
      const client = clients[Math.floor(Math.random() * clients.length)];

      const day = Math.floor(Math.random() * 28) + 1;
      const hour = Math.floor(Math.random() * 8) + 9; // 9h-17h
      const minute = Math.floor(Math.random() * 60);

      const currencyAmount = Math.random() * 10000 + 100;
      const exchangeRate = currency.rate * (0.95 + Math.random() * 0.1);
      const dinarCounterValue = currencyAmount * exchangeRate;

      operations.push({
        id: `OP-${year}${month.toString().padStart(2, '0')}${(i + 1).toString().padStart(3, '0')}`,
        date: new Date(year, month - 1, day, hour, minute).toISOString(),
        operation_number: `OP${year}${month.toString().padStart(2, '0')}${(i + 1).toString().padStart(4, '0')}`,
        type_label: typeOp.label,
        currency_name: currency.name,
        currency_code: currency.code,
        currency_amount: Math.round(currencyAmount * 1000) / 1000,
        exchange_rate: Math.round(exchangeRate * 100000) / 100000,
        dinar_counter_value: Math.round(dinarCounterValue * 1000) / 1000,
        client_name: client.name,
        client_identifier_code: client.id,
        status: Math.random() > 0.1 ? 'ACCEPTEE' : Math.random() > 0.5 ? 'EN_ATTENTE' : 'DECLAREE',
        bureau: {
          id: '1',
          code: 'BC001',
          name: bureauName
        }
      });
    }

    operations.sort((a, b) => new Date(a.date).getTime() - new Date(b.date).getTime());
    return operations;
  }

  formatAmount(amount: number | undefined): string {
    if (amount === undefined || amount === null) {
      return '0.000';
    }
    return new Intl.NumberFormat('fr-TN', {
      minimumFractionDigits: 3,
      maximumFractionDigits: 3
    }).format(amount);
  }

  getStatusClass(status: string): string {
    switch (status) {
      case 'ACCEPTEE': return 'validated';
      case 'EN_ATTENTE': return 'pending';
      case 'DECLAREE': return 'rejected';
      default: return 'pending';
    }
  }
}
