import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { AuthService, User } from '../../services/auth.service';

interface UserWithBureau extends User {
  bureauName?: string;
  lastLoginFormatted?: string;
  isActive: boolean;
}

@Component({
  selector: 'app-users',
  standalone: true,
  imports: [CommonModule, FormsModule, ReactiveFormsModule],
  templateUrl: './users.component.html',
  styleUrls: ['./users.component.scss']
})
export class UsersComponent implements OnInit {
  users: UserWithBureau[] = [];
  filteredUsers: UserWithBureau[] = [];
  loading = false;
  error = '';
  success = '';

  // Modal pour créer/éditer un utilisateur
  showUserModal = false;
  editingUser: UserWithBureau | null = null;
  userForm!: FormGroup;

  // Filtres
  searchTerm = '';
  roleFilter = '';
  statusFilter = '';
  bureauFilter = '';

  // Pagination
  currentPage = 1;
  itemsPerPage = 10;
  totalItems = 0;

  // Options
  availableRoles = [
    { value: 'ROLE_USER', label: 'Utilisateur' },
    { value: 'ROLE_BUREAU_ADMIN', label: 'Admin Bureau' },
    { value: 'ROLE_CENTRAL_BANK_ADMIN', label: 'Admin Banque Centrale' }
  ];

  availableBureaux = [
    { id: 1, name: 'Bureau Central Tunis' },
    { id: 2, name: 'Bureau Sfax Centre' },
    { id: 3, name: 'Bureau Sousse Marina' }
  ];

  constructor(
    private authService: AuthService,
    private formBuilder: FormBuilder
  ) {
    this.initUserForm();
  }

  ngOnInit(): void {
    this.loadUsers();
  }

  initUserForm(): void {
    this.userForm = this.formBuilder.group({
      username: ['', [Validators.required, Validators.minLength(3)]],
      email: ['', [Validators.required, Validators.email]],
      fullName: ['', [Validators.required]],
      password: ['', [Validators.minLength(6)]],
      confirmPassword: [''],
      roles: [['ROLE_USER'], [Validators.required]],
      bureauId: [''],
      isActive: [true]
    });
  }

  loadUsers(): void {
    this.loading = true;
    this.error = '';

    // Simuler des données pour l'instant
    setTimeout(() => {
      this.users = [
        {
          id: 1,
          username: 'admin',
          email: 'admin@bridge.tn',
          firstName: 'Administrateur',
          lastName: 'Principal',
          fullName: 'Administrateur Principal',
          roles: ['ROLE_CENTRAL_BANK_ADMIN'],
          isActive: true,
          lastLoginAt: '2024-01-15T10:30:00Z',
          bureauName: 'Banque Centrale',
          lastLoginFormatted: '15/01/2024 10:30'
        },
        {
          id: 2,
          username: 'bureau_admin_tunis',
          email: 'admin.tunis@bureau.tn',
          firstName: 'Ahmed',
          lastName: 'Ben Ali',
          fullName: 'Ahmed Ben Ali',
          roles: ['ROLE_BUREAU_ADMIN'],
          isActive: true,
          bureau: { id: 1, name: 'Bureau Central Tunis', code: 'BCT001' },
          lastLoginAt: '2024-01-14T14:20:00Z',
          bureauName: 'Bureau Central Tunis',
          lastLoginFormatted: '14/01/2024 14:20'
        },
        {
          id: 3,
          username: 'user_sfax',
          email: 'user.sfax@bureau.tn',
          firstName: 'Fatma',
          lastName: 'Trabelsi',
          fullName: 'Fatma Trabelsi',
          roles: ['ROLE_USER'],
          isActive: true,
          bureau: { id: 2, name: 'Bureau Sfax Centre', code: 'BSF002' },
          lastLoginAt: '2024-01-13T09:15:00Z',
          bureauName: 'Bureau Sfax Centre',
          lastLoginFormatted: '13/01/2024 09:15'
        },
        {
          id: 4,
          username: 'user_sousse',
          email: 'user.sousse@bureau.tn',
          firstName: 'Mohamed',
          lastName: 'Gharbi',
          fullName: 'Mohamed Gharbi',
          roles: ['ROLE_USER'],
          isActive: false,
          bureau: { id: 3, name: 'Bureau Sousse Marina', code: 'BSS003' },
          lastLoginAt: '2024-01-10T16:45:00Z',
          bureauName: 'Bureau Sousse Marina',
          lastLoginFormatted: '10/01/2024 16:45'
        }
      ];

      this.applyFilters();
      this.loading = false;
    }, 1000);
  }

  applyFilters(): void {
    this.filteredUsers = this.users.filter(user => {
      const matchesSearch = !this.searchTerm ||
        user.fullName.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
        user.username.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
        user.email.toLowerCase().includes(this.searchTerm.toLowerCase());

      const matchesRole = !this.roleFilter || user.roles.includes(this.roleFilter);
      const matchesStatus = !this.statusFilter ||
        (this.statusFilter === 'active' && user.isActive) ||
        (this.statusFilter === 'inactive' && !user.isActive);
      const matchesBureau = !this.bureauFilter || user.bureau?.id?.toString() === this.bureauFilter;

      return matchesSearch && matchesRole && matchesStatus && matchesBureau;
    });

    this.totalItems = this.filteredUsers.length;
    this.currentPage = 1;
  }

  get paginatedUsers(): UserWithBureau[] {
    const startIndex = (this.currentPage - 1) * this.itemsPerPage;
    const endIndex = startIndex + this.itemsPerPage;
    return this.filteredUsers.slice(startIndex, endIndex);
  }

  get totalPages(): number {
    return Math.ceil(this.totalItems / this.itemsPerPage);
  }

  changePage(page: number): void {
    if (page >= 1 && page <= this.totalPages) {
      this.currentPage = page;
    }
  }

  getRoleLabel(role: string): string {
    const roleObj = this.availableRoles.find(r => r.value === role);
    return roleObj ? roleObj.label : role;
  }

  getUserRoles(user: UserWithBureau): string {
    return user.roles.map(role => this.getRoleLabel(role)).join(', ');
  }

  openCreateUserModal(): void {
    this.editingUser = null;
    this.userForm.reset();
    this.userForm.patchValue({
      roles: ['ROLE_USER'],
      isActive: true
    });
    this.showUserModal = true;
  }

  openEditUserModal(user: UserWithBureau): void {
    this.editingUser = user;
    this.userForm.patchValue({
      username: user.username,
      email: user.email,
      fullName: user.fullName,
      roles: user.roles,
      bureauId: user.bureau?.id?.toString() || '',
      isActive: user.isActive
    });
    // Ne pas remplir le mot de passe lors de l'édition
    this.userForm.get('password')?.clearValidators();
    this.userForm.get('password')?.updateValueAndValidity();
    this.showUserModal = true;
  }

  closeUserModal(): void {
    this.showUserModal = false;
    this.editingUser = null;
    this.userForm.reset();
    this.initUserForm(); // Réinitialiser les validateurs
  }

  onSubmitUser(): void {
    if (this.userForm.valid) {
      const formData = this.userForm.value;

      if (this.editingUser) {
        // Mise à jour
        console.log('Update user:', formData);
        this.success = 'Utilisateur mis à jour avec succès !';
      } else {
        // Création
        console.log('Create user:', formData);
        this.success = 'Utilisateur créé avec succès !';
      }

      this.closeUserModal();
      // TODO: Implémenter l'appel API réel
      setTimeout(() => this.loadUsers(), 500);
    }
  }

  toggleUserStatus(user: UserWithBureau): void {
    const action = user.isActive ? 'désactiver' : 'activer';
    if (confirm(`Êtes-vous sûr de vouloir ${action} l'utilisateur "${user.fullName}" ?`)) {
      // TODO: Implémenter l'appel API
      console.log(`Toggle status for user: ${user.id}`);
      this.success = `Utilisateur ${user.isActive ? 'désactivé' : 'activé'} avec succès !`;
      setTimeout(() => this.loadUsers(), 500);
    }
  }

  deleteUser(user: UserWithBureau): void {
    if (confirm(`Êtes-vous sûr de vouloir supprimer l'utilisateur "${user.fullName}" ?`)) {
      // TODO: Implémenter l'appel API
      console.log('Delete user:', user.id);
      this.success = 'Utilisateur supprimé avec succès !';
      setTimeout(() => this.loadUsers(), 500);
    }
  }

  clearFilters(): void {
    this.searchTerm = '';
    this.roleFilter = '';
    this.statusFilter = '';
    this.bureauFilter = '';
    this.applyFilters();
  }

  get isFormValid(): boolean {
    return this.userForm.valid;
  }

  get isCurrentUserCentralBankAdmin(): boolean {
    return this.authService.isCentralBankAdmin();
  }

  getActiveUsersCount(): number {
    return this.users.filter(u => u.isActive).length;
  }

  getAdminUsersCount(): number {
    return this.users.filter(u => u.roles.some(r => r.includes('ADMIN'))).length;
  }
}
