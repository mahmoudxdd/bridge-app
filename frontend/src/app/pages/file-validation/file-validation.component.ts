import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { FileValidationService, DeclarationFile, FileUploadResponse } from '../../services/file-validation.service';
import { OperationService } from '../../services/operation.service';
import { AuthService } from '../../services/auth.service';
import { BureauChange } from '../../models/operation.model';

@Component({
  selector: 'app-file-validation',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './file-validation.component.html',
  styleUrl: './file-validation.component.scss'
})
export class FileValidationComponent implements OnInit {

  // États de l'interface
  isUploading = false;
  isLoadingFiles = false;
  dragOver = false;

  // Données
  bureauxChange: BureauChange[] = [];
  selectedBureauId = '';
  declarationFiles: DeclarationFile[] = [];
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

  // Filtres
  statusFilter = '';
  periodFilter = '';

  // Détails de validation
  showValidationDetails = false;
  selectedFileForDetails: DeclarationFile | null = null;
  validationErrors: any[] = [];
  validationWarnings: any[] = [];

  constructor(
    private fileValidationService: FileValidationService,
    private operationService: OperationService,
    private authService: AuthService
  ) {}

  ngOnInit(): void {
    this.loadBureauxChange();
    this.loadDeclarationFiles();
    this.loadStats();
  }

  loadBureauxChange(): void {
    this.operationService.getBureauxChange().subscribe({
      next: (bureaux) => {
        this.bureauxChange = bureaux;
        if (bureaux.length > 0) {
          this.selectedBureauId = bureaux[0].id;
          this.onBureauChange();
        }
      },
      error: (error) => {
        this.errorMessage = 'Erreur lors du chargement des bureaux de change';
        console.error('Erreur:', error);
      }
    });
  }

  loadDeclarationFiles(): void {
    if (!this.selectedBureauId) return;

    this.isLoadingFiles = true;
    this.fileValidationService.getFilesList(parseInt(this.selectedBureauId), this.statusFilter, this.periodFilter).subscribe({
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

  updateStats(): void {
    this.totalFichiers = this.declarationFiles.length;
    this.fichiersValides = this.declarationFiles.filter(f => f.validation_status === 'VALID').length;
    this.fichiersEnErreur = this.declarationFiles.filter(f => ['INVALID', 'ERROR'].includes(f.validation_status)).length;
    this.fichiersEnAttente = this.declarationFiles.filter(f => f.validation_status === 'PENDING').length;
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

  onFileSelected(event: any): void {
    const file = event.target.files[0];
    if (file) {
      this.handleFileSelection(file);
    }
  }

  handleFileSelection(file: File): void {
    this.clearMessages();

    const validation = this.fileValidationService.validateFileBeforeUpload(file);
    if (!validation.valid) {
      this.errorMessage = validation.message || 'Fichier invalide';
      return;
    }

    this.selectedFile = file;
  }

  uploadFile(): void {
    if (!this.selectedFile || !this.selectedBureauId) {
      this.errorMessage = 'Veuillez sélectionner un fichier et un bureau de change';
      return;
    }

    this.isUploading = true;
    this.clearMessages();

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
        } else {
          this.errorMessage = response.message || 'Erreur lors du traitement du fichier';
        }

        this.loadDeclarationFiles();
        this.loadStats();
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



  onBureauChange(): void {
    this.loadDeclarationFiles();
    this.loadStats();
  }

  onFilterChange(): void {
    this.loadDeclarationFiles();
  }

  refreshData(): void {
    this.loadDeclarationFiles();
    this.loadStats();
  }

  resetFileInput(): void {
    const fileInput = document.getElementById('fileInput') as HTMLInputElement;
    if (fileInput) {
      fileInput.value = '';
    }
  }

  clearMessages(): void {
    this.successMessage = '';
    this.errorMessage = '';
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

  getSupportedFileTypes(): string {
    return this.fileValidationService.getSupportedFileTypes().join(', ').toUpperCase();
  }

  canUpload(): boolean {
    return this.authService.isAuthenticated && !!this.selectedBureauId;
  }

  getBureauNom(id: string): string {
    const bureau = this.bureauxChange.find(b => b.id === id);
    return bureau ? bureau.nom : 'Bureau inconnu';
  }

  /**
   * Affiche les détails de validation d'un fichier
   */
  viewFileDetails(file: DeclarationFile): void {
    this.selectedFileForDetails = file;
    this.showValidationDetails = true;

    // Charger les détails de validation depuis le backend
    this.loadValidationDetails(file.id);
  }

  /**
   * Charge les détails de validation depuis le backend
   */
  private loadValidationDetails(fileId: number): void {
    this.fileValidationService.getValidationDetails(fileId).subscribe({
      next: (response) => {
        if (response.success) {
          this.validationErrors = response.data.errors || [];
          this.validationWarnings = response.data.warnings || [];
        }
      },
      error: (error) => {
        console.error('Erreur lors du chargement des détails:', error);
        this.errorMessage = 'Impossible de charger les détails de validation';
      }
    });
  }

  /**
   * Ferme la modal des détails de validation
   */
  closeValidationDetails(): void {
    this.showValidationDetails = false;
    this.selectedFileForDetails = null;
    this.validationErrors = [];
    this.validationWarnings = [];
  }

  /**
   * Retourne l'icône appropriée pour le type d'erreur
   */
  getErrorIcon(errorCode: string): string {
    const iconMap: { [key: string]: string } = {
      'MISSING_FIELD': 'fas fa-exclamation-circle',
      'INVALID_LENGTH': 'fas fa-ruler',
      'INVALID_VALUE': 'fas fa-times-circle',
      'INVALID_FORMAT': 'fas fa-format-quote',
      'INVALID_TYPE': 'fas fa-question-circle',
      'INVALID_BUREAU': 'fas fa-building',
      'INVALID_CURRENCY': 'fas fa-money-bill-wave',
      'COUNT_MISMATCH': 'fas fa-list-ol',
      'MISSING_REQUIRED_FIELD': 'fas fa-asterisk'
    };
    return iconMap[errorCode] || 'fas fa-exclamation-triangle';
  }

  /**
   * Retourne la couleur appropriée pour le type d'erreur
   */
  getErrorColor(severity: string): string {
    return severity === 'ERROR' ? 'error' : 'warning';
  }
}
