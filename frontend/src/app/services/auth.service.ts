import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { BehaviorSubject, Observable, throwError } from 'rxjs';
import { map, catchError, tap } from 'rxjs/operators';
import { Router } from '@angular/router';
import { environment } from '../../environments/environment';

export interface User {
  id: number;
  username: string;
  email: string;
  firstName: string;
  lastName: string;
  fullName: string;
  roles: string[];
  bureau?: {
    id: number;
    code: string;
    name: string;
  };
  lastLoginAt?: string;
}

export interface AuthResponse {
  success: boolean;
  message: string;
  data?: {
    token: string;
    expiresIn: number;
    tokenType: string;
    rememberMe: boolean;
    user: User;
  };
  errors?: any;
}

@Injectable({
  providedIn: 'root'
})
export class AuthService {
  private readonly API_URL = `${environment.apiUrl}/auth`;
  private readonly TOKEN_KEY = 'bridge_auth_token';
  private readonly USER_KEY = 'bridge_user_data';
  private readonly REMEMBER_ME_KEY = 'bridge_remember_me';

  private currentUserSubject = new BehaviorSubject<User | null>(null);
  public currentUser$ = this.currentUserSubject.asObservable();

  private isAuthenticatedSubject = new BehaviorSubject<boolean>(false);
  public isAuthenticated$ = this.isAuthenticatedSubject.asObservable();

  private tokenExpirationTimer: any;

  constructor(
    private http: HttpClient,
    private router: Router
  ) {
    this.initializeAuth();
  }

  private initializeAuth(): void {
    const token = this.getStoredToken();
    const userData = this.getStoredUserData();

    if (token && userData) {
      // Restaurer immédiatement l'état d'authentification pour éviter les redirections
      this.currentUserSubject.next(userData);
      this.isAuthenticatedSubject.next(true);

      // Vérifier si le token est encore valide en appelant l'API en arrière-plan
      this.validateStoredToken(token, userData);
    }
  }

  private validateStoredToken(token: string, userData: User): void {
    // Vérifier la validité du token avec l'API
    const headers = new HttpHeaders().set('Authorization', `Bearer ${token}`);

    this.http.get<AuthResponse>(`${this.API_URL}/me`, { headers }).subscribe({
      next: (response) => {
        if (response.success && response.data) {
          // Token valide, restaurer la session
          this.currentUserSubject.next(response.data.user);
          this.isAuthenticatedSubject.next(true);

          // Restaurer le timer selon le mode "Remember Me"
          const rememberMe = this.getRememberMe();
          this.startTokenExpirationTimer(rememberMe);

          // Rediriger vers la page appropriée si on est sur la page de login
          if (this.router.url === '/login' || this.router.url === '/') {
            if (response.data.user.roles.includes('ROLE_CENTRAL_BANK_ADMIN')) {
              this.router.navigate(['/dashboard']);
            } else {
              this.router.navigate(['/central-bank']);
            }
          }
        } else {
          // Token invalide, nettoyer
          this.clearAuthData();
        }
      },
      error: () => {
        // Token expiré ou invalide, nettoyer
        this.clearAuthData();
      }
    });
  }

  login(username: string, password: string, rememberMe: boolean = false): Observable<AuthResponse> {
    const loginData = { username, password, rememberMe };

    return this.http.post<AuthResponse>(`${this.API_URL}/login`, loginData)
      .pipe(
        tap(response => {
          if (response.success && response.data) {
            this.handleAuthSuccess(response.data);
          }
        }),
        catchError(this.handleError)
      );
  }

  logout(): void {
    // Suppression de toutes les données d'authentification côté client
    this.clearAuthData();
    this.currentUserSubject.next(null);
    this.isAuthenticatedSubject.next(false);
    this.clearTokenExpirationTimer();

    // Appel optionnel au backend pour logging
    this.http.post(`${this.API_URL}/logout`, {}).subscribe();

    this.router.navigate(['/login']);
  }

  refreshToken(): Observable<AuthResponse> {
    const token = this.getStoredToken();
    if (!token) {
      return throwError('No token available');
    }

    const headers = new HttpHeaders().set('Authorization', `Bearer ${token}`);

    return this.http.post<AuthResponse>(`${this.API_URL}/refresh`, {}, { headers })
      .pipe(
        tap(response => {
          if (response.success && response.data) {
            // Mettre à jour seulement le token, pas les données utilisateur
            this.storeToken(response.data.token);
            this.startTokenExpirationTimer();
          }
        }),
        catchError(error => {
          this.logout();
          return throwError(error);
        })
      );
  }

  getCurrentUser(): Observable<User | null> {
    const token = this.getStoredToken();
    if (!token) {
      return throwError('No token available');
    }

    const headers = new HttpHeaders().set('Authorization', `Bearer ${token}`);

    return this.http.get<AuthResponse>(`${this.API_URL}/me`, { headers })
      .pipe(
        map(response => {
          if (response.success && response.data) {
            return response.data.user;
          }
          return null;
        }),
        catchError(error => {
          this.logout();
          return throwError(error);
        })
      );
  }

  getToken(): string | null {
    return this.getStoredToken();
  }

  private handleAuthSuccess(authData: any): void {
    // Stocker les données d'authentification
    this.storeToken(authData.token);
    this.storeUserData(authData.user);
    this.storeRememberMe(authData.rememberMe || false);

    this.currentUserSubject.next(authData.user);
    this.isAuthenticatedSubject.next(true);

    // Démarrer le timer d'expiration selon le mode "Remember Me"
    this.startTokenExpirationTimer(authData.rememberMe || false, authData.expiresIn);
  }

  private storeToken(token: string): void {
    // Utiliser localStorage pour session persistante
    localStorage.setItem(this.TOKEN_KEY, token);
  }

  private storeUserData(user: User): void {
    // Utiliser localStorage pour session persistante
    localStorage.setItem(this.USER_KEY, JSON.stringify(user));
  }

  private storeRememberMe(rememberMe: boolean): void {
    localStorage.setItem(this.REMEMBER_ME_KEY, JSON.stringify(rememberMe));
  }

  private getStoredToken(): string | null {
    return localStorage.getItem(this.TOKEN_KEY);
  }

  private getStoredUserData(): User | null {
    const userData = localStorage.getItem(this.USER_KEY);
    return userData ? JSON.parse(userData) : null;
  }

  private getRememberMe(): boolean {
    const rememberMe = localStorage.getItem(this.REMEMBER_ME_KEY);
    return rememberMe ? JSON.parse(rememberMe) : false;
  }

  private clearAuthData(): void {
    localStorage.removeItem(this.TOKEN_KEY);
    localStorage.removeItem(this.USER_KEY);
    localStorage.removeItem(this.REMEMBER_ME_KEY);
  }

  private startTokenExpirationTimer(rememberMe: boolean = false, expiresIn?: number): void {
    this.clearTokenExpirationTimer();

    if (rememberMe) {
      // Pas de timer d'expiration pour "Remember Me" - session permanente jusqu'à déconnexion manuelle
      console.log('Session "Remember Me" activée - pas d\'expiration automatique');
      return;
    }

    // Timer normal de 2 heures ou durée personnalisée
    const timeout = expiresIn ? expiresIn * 1000 : (2 * 60 * 60 * 1000);
    this.tokenExpirationTimer = setTimeout(() => {
      this.logout();
    }, timeout);
  }

  private clearTokenExpirationTimer(): void {
    if (this.tokenExpirationTimer) {
      clearTimeout(this.tokenExpirationTimer);
      this.tokenExpirationTimer = null;
    }
  }

  private handleError(error: any): Observable<never> {
    let errorMessage = 'Une erreur est survenue';

    if (error.error?.message) {
      errorMessage = error.error.message;
    } else if (error.message) {
      errorMessage = error.message;
    }

    return throwError(errorMessage);
  }

  // Getters utiles
  get currentUserValue(): User | null {
    return this.currentUserSubject.value;
  }

  get isAuthenticated(): boolean {
    return this.isAuthenticatedSubject.value;
  }

  get token(): string | null {
    return this.getStoredToken();
  }

  hasRole(role: string): boolean {
    const user = this.currentUserValue;
    return user ? user.roles.includes(role) : false;
  }

  isCentralBankAdmin(): boolean {
    return this.hasRole('ROLE_CENTRAL_BANK_ADMIN');
  }

  isBureauAdmin(): boolean {
    return this.hasRole('ROLE_BUREAU_ADMIN');
  }

  isBureauUser(): boolean {
    return this.hasRole('ROLE_BUREAU_USER');
  }

  // Méthode pour rediriger vers la page appropriée selon le rôle
  redirectToAppropriateRoute(): void {
    const user = this.currentUserValue;
    if (user) {
      if (user.roles.includes('ROLE_CENTRAL_BANK_ADMIN')) {
        this.router.navigate(['/dashboard']);
      } else {
        this.router.navigate(['/central-bank']);
      }
    } else {
      this.router.navigate(['/login']);
    }
  }
}
