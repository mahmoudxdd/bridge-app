import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { AuthService, User } from '../../services/auth.service';
import { Router } from '@angular/router';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './dashboard.component.html',
  styleUrls: ['./dashboard.component.scss']
})
export class DashboardComponent implements OnInit {
  currentUser: User | null = null;
  loading = true;
  rememberMe = false;

  constructor(
    private authService: AuthService,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.authService.currentUser$.subscribe(user => {
      this.currentUser = user;
      this.loading = false;
    });

    // Vérifier le statut "Remember Me"
    this.rememberMe = this.getRememberMeStatus();
  }

  private getRememberMeStatus(): boolean {
    const rememberMe = localStorage.getItem('bridge_remember_me');
    return rememberMe ? JSON.parse(rememberMe) : false;
  }

  logout(): void {
    this.authService.logout();
  }

  get userDisplayName(): string {
    return this.currentUser?.fullName || this.currentUser?.username || 'Utilisateur';
  }

  get bureauName(): string {
    return this.currentUser?.bureau?.name || 'Bureau non défini';
  }

  get userRoles(): string[] {
    return this.currentUser?.roles || [];
  }

  isCentralBankAdmin(): boolean {
    return this.authService.isCentralBankAdmin();
  }

  isBureauAdmin(): boolean {
    return this.authService.isBureauAdmin();
  }

  // Navigation methods for admin actions
  navigateToCreateBureau(): void {
    this.router.navigate(['/create-bureau']);
  }

  navigateToCreateUser(): void {
    // TODO: Implement user creation component
    console.log('Navigate to create user');
  }

  navigateToBureauxList(): void {
    // TODO: Implement bureaux list component
    console.log('Navigate to bureaux list');
  }
}
