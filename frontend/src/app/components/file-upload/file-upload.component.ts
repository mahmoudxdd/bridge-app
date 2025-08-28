import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { FileProcessingService } from '../../services/file-processing.service';
import { FileValidationService, DeclarationFile, FileUploadResponse } from '../../services/file-validation.service';
import { OperationService } from '../../services/operation.service';
import { AuthService } from '../../services/auth.service';
import { FichierDeclaration, ResultatImport, BureauChange } from '../../models/operation.model';

@Component({
  selector: 'app-file-upload',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './file-upload.component.html',
  styleUrl: './file-upload.component.scss'
})
export class FileUploadComponent implements OnInit {

  // États de l'interface
  isUploading = false;
  isLoadingFiles = false;
  dragOver = false;

  // Données
  bureauxChange: BureauChange[] = [];
  selectedBureauId = '';
  fichiersStockes: FichierDeclaration[] = [];
  declarationFiles: DeclarationFile[] = [];
  dernierResultat: ResultatImport | null = null;
  lastValidationResult: FileUploadResponse | null = null;

  // Messages
  successMessage = '';
  errorMessage = '';

  // Fichier sélectionné
  selectedFile: File | null = null;
  declarationPeriod = '';

  // Statistiques
  totalFichiers = 0;
  fichiersValides = 0;
  fichiersEnErreur = 0;
  fichiersEnAttente = 0;

  constructor(
    private fileProcessingService: FileProcessingService,
    private fileValidationService: FileValidationService,
    private operationService: OperationService,
    private authService: AuthService
  ) {}

  ngOnInit(): void {
    this.loadBureauxChange();
    this.loadFichiersStockes();
    this.loadDeclarationFiles();
    this.loadStats();
  }

  loadBureauxChange(): void {
    this.operationService.getBureauxChange().subscribe({
      next: (bureaux) => {
        this.bureauxChange = bureaux;
        if (bureaux.length > 0) {
          this.selectedBureauId = bureaux[0].id;
        }
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors du chargement des bureaux de change';
        console.error('Erreur:', error);
      }
    });
  }

  loadFichiersStockes(): void {
    this.isLoadingFiles = true;
    this.fileProcessingService.getFichiersStockes().subscribe({
      next: (fichiers) => {
        this.fichiersStockes = fichiers.sort((a, b) =>
          new Date(b.dateUpload).getTime() - new Date(a.dateUpload).getTime()
        );
        this.isLoadingFiles = false;
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors du chargement des fichiers';
        this.isLoadingFiles = false;
        console.error('Erreur:', error);
      }
    });
  }

  // Gestion du drag & drop
  onDragOver(event: DragEvent): void {
    event.preventDefault();
    this.dragOver = true;
  }

  onDragLeave(event: DragEvent): void {
    event.preventDefault();
    this.dragOver = false;
  }

  onDrop(event: DragEvent): void {
    event.preventDefault();
    this.dragOver = false;

    const files = event.dataTransfer?.files;
    if (files && files.length > 0) {
      this.handleFileSelection(files[0]);
    }
  }

  // Sélection de fichier via input
  onFileSelected(event: any): void {
    const file = event.target.files[0];
    if (file) {
      this.handleFileSelection(file);
    }
  }

  // Traitement du fichier sélectionné
  handleFileSelection(file: File): void {
    this.clearMessages();

    // Validation du type de fichier
    if (!this.isValidFileType(file)) {
      this.errorMessage = 'Type de fichier non supporté. Veuillez utiliser un fichier CSV ou Excel (.csv, .xlsx, .xls)';
      return;
    }

    // Validation de la taille
    if (file.size > 10 * 1024 * 1024) { // 10MB max
      this.errorMessage = 'Le fichier est trop volumineux. Taille maximale: 10MB';
      return;
    }

    this.selectedFile = file;
  }

  // Uploader et traiter le fichier avec validation BCT
  uploadFile(): void {
    if (!this.selectedFile || !this.selectedBureauId) {
      this.errorMessage = 'Veuillez sélectionner un fichier et un bureau de change';
      return;
    }

    this.isUploading = true;
    this.clearMessages();

    // Utiliser l'API de validation BCT
    this.fileValidationService.uploadFile(
      this.selectedFile,
      parseInt(this.selectedBureauId),
      this.declarationPeriod || undefined
    ).subscribe({
      next: (response) => {
        this.isUploading = false;
        this.lastValidationResult = response;

        if (response.success && response.data) {
          const data = response.data;

          if (data.is_valid) {
            this.successMessage = `Fichier validé avec succès! ${data.operations_count || 0} opérations détectées.`;
          } else {
            this.errorMessage = `Fichier invalide: ${data.errors_count} erreur(s) détectée(s)`;
          }

          // Afficher les détails de validation
          if (data.validation_details) {
            console.log('Détails de validation:', data.validation_details);
          }
        } else {
          this.errorMessage = response.message || 'Erreur lors du traitement du fichier';
        }

        // Recharger les listes
        this.loadFichiersStockes();
        this.loadDeclarationFiles();
        this.loadStats();

        // Réinitialiser la sélection
        this.selectedFile = null;
        this.resetFileInput();
      },
      error: (error) => {
        this.isUploading = false;
        this.errorMessage = error.error?.message || 'Erreur lors du traitement du fichier';
        console.error('Erreur:', error);
      }
    });
  }

  // Supprimer un fichier
  supprimerFichier(id: string): void {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce fichier ?')) {
      this.fileProcessingService.supprimerFichier(id).subscribe({
        next: (success) => {
          if (success) {
            this.successMessage = 'Fichier supprimé avec succès';
            this.loadFichiersStockes();
          } else {
            this.errorMessage = 'Erreur lors de la suppression du fichier';
          }
        },
        error: (error) => {
          this.errorMessage = 'Erreur lors de la suppression du fichier';
          console.error('Erreur:', error);
        }
      });
    }
  }

  // Charger les fichiers de déclaration avec validation BCT
  loadDeclarationFiles(): void {
    if (!this.selectedBureauId) return;

    this.isLoadingFiles = true;
    this.fileValidationService.getFilesList(parseInt(this.selectedBureauId)).subscribe({
      next: (response) => {
        if (response.success) {
          this.declarationFiles = response.data;
          this.updateStats();
        }
        this.isLoadingFiles = false;
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors du chargement des fichiers de validation';
        this.isLoadingFiles = false;
        console.error('Erreur:', error);
      }
    });
  }

  // Charger les statistiques
  loadStats(): void {
    if (!this.selectedBureauId) return;

    this.fileValidationService.getStats(parseInt(this.selectedBureauId)).subscribe({
      next: (response) => {
        if (response.success) {
          const stats = response.data.status_counts;
          this.totalFichiers = response.data.total_files;
          this.fichiersValides = stats.VALID;
          this.fichiersEnErreur = stats.INVALID + stats.ERROR;
          this.fichiersEnAttente = stats.PENDING;
        }
      },
      error: (error) => {
        console.error('Erreur lors du chargement des statistiques:', error);
      }
    });
  }

  // Mettre à jour les statistiques locales
  updateStats(): void {
    this.totalFichiers = this.declarationFiles.length;
    this.fichiersValides = this.declarationFiles.filter(f => f.validation_status === 'VALID').length;
    this.fichiersEnErreur = this.declarationFiles.filter(f => ['INVALID', 'ERROR'].includes(f.validation_status)).length;
    this.fichiersEnAttente = this.declarationFiles.filter(f => f.validation_status === 'PENDING').length;
  }

  // Validation du type de fichier (mise à jour pour BCT)
  private isValidFileType(file: File): boolean {
    const validation = this.fileValidationService.validateFileBeforeUpload(file);
    if (!validation.valid) {
      this.errorMessage = validation.message || 'Fichier invalide';
      return false;
    }
    return true;
  }

  // Réinitialiser l'input file
  resetFileInput(): void {
    const fileInput = document.getElementById('fileInput') as HTMLInputElement;
    if (fileInput) {
      fileInput.value = '';
    }
  }

  // Effacer les messages
  clearMessages(): void {
    this.successMessage = '';
    this.errorMessage = '';
  }

  // Obtenir la classe CSS pour le statut
  getStatutClass(statut: string): string {
    switch (statut) {
      case 'VALIDE': return 'status-valide';
      case 'TRAITE': return 'status-traite';
      case 'ERREUR': return 'status-erreur';
      case 'EN_ATTENTE': return 'status-attente';
      default: return '';
    }
  }



  // Obtenir le nom du bureau de change
  getBureauNom(id: string): string {
    const bureau = this.bureauxChange.find(b => b.id === id);
    return bureau ? bureau.nom : 'Bureau inconnu';
  }

  // Propriété pour les statistiques
  get fichiers(): FichierDeclaration[] {
    return this.fichiersStockes;
  }

  exporterDonnees(): void {
    // Logique d'export des données
    console.log('Export des fichiers de déclaration');
    // TODO: Implémenter l'export CSV/Excel
  }

  getFichiersByStatut(statut: string): FichierDeclaration[] {
    return this.fichiersStockes.filter(f => f.statut === statut);
  }

  // Nouvelles méthodes pour la validation BCT
  getDeclarationFilesByStatus(status: string): DeclarationFile[] {
    return this.declarationFiles.filter(f => f.validation_status === status);
  }

  getValidationStatusLabel(status: string): string {
    return this.fileValidationService.getStatusLabel(status);
  }

  getValidationStatusColor(status: string): string {
    return this.fileValidationService.getStatusColor(status);
  }

  formatFileSize(bytes: number): string {
    return this.fileValidationService.formatFileSize(bytes);
  }

  formatAmount(amount: string | number): string {
    return this.fileValidationService.formatAmount(amount);
  }

  // Voir les détails d'un fichier de validation
  viewFileDetails(file: DeclarationFile): void {
    this.fileValidationService.getFileDetails(file.id).subscribe({
      next: (response) => {
        if (response.success) {
          console.log('Détails du fichier:', response.data);
          // Ici vous pouvez ouvrir une modal avec les détails
          this.showFileDetailsModal(response.data);
        }
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors du chargement des détails du fichier';
        console.error('Erreur:', error);
      }
    });
  }

  // Afficher la modal des détails (à implémenter)
  showFileDetailsModal(file: DeclarationFile): void {
    // TODO: Implémenter l'affichage des détails dans une modal
    console.log('Affichage des détails:', file);
  }

  // Rafraîchir les données
  refreshData(): void {
    this.loadDeclarationFiles();
    this.loadStats();
  }

  // Gérer le changement de bureau
  onBureauChange(): void {
    this.loadDeclarationFiles();
    this.loadStats();
  }

  // Obtenir les types de fichiers supportés
  getSupportedFileTypes(): string {
    return this.fileValidationService.getSupportedFileTypes().join(', ').toUpperCase();
  }

  // Vérifier si l'utilisateur peut uploader
  canUpload(): boolean {
    return this.authService.isAuthenticated && !!this.selectedBureauId;
  }
}
