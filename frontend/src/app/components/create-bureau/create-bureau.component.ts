import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { BureauService, CreateBureauRequest } from '../../services/bureau.service';
import { AuthService } from '../../services/auth.service';

@Component({
  selector: 'app-create-bureau',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  templateUrl: './create-bureau.component.html',
  styleUrls: ['./create-bureau.component.scss']
})
export class CreateBureauComponent implements OnInit {
  bureauForm!: FormGroup;
  loading = false;
  submitted = false;
  error = '';
  success = '';

  constructor(
    private formBuilder: FormBuilder,
    private bureauService: BureauService,
    private authService: AuthService,
    private router: Router
  ) {
    // Vérifier les permissions
    if (!this.authService.isCentralBankAdmin()) {
      this.router.navigate(['/access-denied']);
      return;
    }

    this.initializeForm();
  }

  private initializeForm(): void {
    this.bureauForm = this.formBuilder.group({
      code: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(20)]],
      name: ['', [Validators.required, Validators.minLength(3)]],
      licenseNumber: ['', [Validators.required, Validators.minLength(5)]],
      address: ['', [Validators.required]],
      city: ['', [Validators.required]],
      postalCode: [''],
      phone: [''],
      fax: [''],
      email: ['', [Validators.email]],
      managerName: [''],
      managerPhone: [''],
      licenseExpiryDate: ['']
    });
  }

  ngOnInit(): void {}

  get f() { 
    return this.bureauForm.controls; 
  }

  onSubmit(): void {
    this.submitted = true;
    this.error = '';
    this.success = '';

    if (this.bureauForm.invalid) {
      return;
    }

    this.loading = true;
    
    const bureauData: CreateBureauRequest = {
      ...this.bureauForm.value,
      code: this.bureauForm.value.code.toUpperCase()
    };

    // Supprimer les champs vides optionnels
    Object.keys(bureauData).forEach(key => {
      if (bureauData[key as keyof CreateBureauRequest] === '') {
        delete bureauData[key as keyof CreateBureauRequest];
      }
    });

    this.bureauService.createBureau(bureauData).subscribe({
      next: (response) => {
        if (response.success) {
          this.success = 'Bureau créé avec succès !';
          this.bureauForm.reset();
          this.submitted = false;
          
          // Rediriger après 2 secondes
          setTimeout(() => {
            this.router.navigate(['/dashboard']);
          }, 2000);
        } else {
          this.error = response.message || 'Erreur lors de la création du bureau';
        }
        this.loading = false;
      },
      error: (error) => {
        this.error = error || 'Erreur lors de la création du bureau';
        this.loading = false;
      }
    });
  }

  goBack(): void {
    this.router.navigate(['/dashboard']);
  }

  isFieldInvalid(fieldName: string): boolean {
    const field = this.bureauForm.get(fieldName);
    return !!(field && field.invalid && (field.dirty || field.touched || this.submitted));
  }

  getFieldError(fieldName: string): string {
    const field = this.bureauForm.get(fieldName);
    
    if (field?.errors) {
      if (field.errors['required']) {
        return `${this.getFieldLabel(fieldName)} est obligatoire`;
      }
      if (field.errors['minlength']) {
        const requiredLength = field.errors['minlength'].requiredLength;
        return `${this.getFieldLabel(fieldName)} doit contenir au moins ${requiredLength} caractères`;
      }
      if (field.errors['maxlength']) {
        const maxLength = field.errors['maxlength'].requiredLength;
        return `${this.getFieldLabel(fieldName)} ne peut pas dépasser ${maxLength} caractères`;
      }
      if (field.errors['email']) {
        return 'Format d\'email invalide';
      }
    }
    
    return '';
  }

  private getFieldLabel(fieldName: string): string {
    const labels: { [key: string]: string } = {
      code: 'Le code du bureau',
      name: 'Le nom du bureau',
      licenseNumber: 'Le numéro de licence',
      address: 'L\'adresse',
      city: 'La ville',
      postalCode: 'Le code postal',
      phone: 'Le téléphone',
      fax: 'Le fax',
      email: 'L\'email',
      managerName: 'Le nom du responsable',
      managerPhone: 'Le téléphone du responsable'
    };
    return labels[fieldName] || fieldName;
  }
}
