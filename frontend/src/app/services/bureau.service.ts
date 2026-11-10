import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Observable } from 'rxjs';
import { AuthService } from './auth.service';
import { environment } from '../../environments/environment';

export interface Bureau {
  id: number;
  code: string;
  name: string;
  licenseNumber: string;
  address: string;
  city: string;
  postalCode?: string;
  phone?: string;
  fax?: string;
  email?: string;
  managerName?: string;
  managerPhone?: string;
  isActive: boolean;
  createdAt: string;
}

export interface CreateBureauRequest {
  code: string;
  name: string;
  licenseNumber: string;
  address: string;
  city: string;
  postalCode?: string;
  phone?: string;
  fax?: string;
  email?: string;
  managerName?: string;
  managerPhone?: string;
  licenseExpiryDate?: string;
}

export interface CreateUserRequest {
  username: string;
  email: string;
  password: string;
  firstName: string;
  lastName: string;
  phone?: string;
  bureauId: number;
  roles?: string[];
}

export interface ApiResponse<T> {
  success: boolean;
  message: string;
  data?: T;
  errors?: any;
}

@Injectable({
  providedIn: 'root'
})
export class BureauService {
  private readonly API_URL = `${environment.apiUrl}/auth`;

  constructor(
    private http: HttpClient,
    private authService: AuthService
  ) {}

  private getHeaders(): HttpHeaders {
    const token = this.authService.token;
    return new HttpHeaders().set('Authorization', `Bearer ${token}`);
  }

  // Gestion des bureaux
  getBureaux(): Observable<ApiResponse<{ bureaux: Bureau[], total: number }>> {
    return this.http.get<ApiResponse<{ bureaux: Bureau[], total: number }>>(
      `${this.API_URL}/bureaux`,
      { headers: this.getHeaders() }
    );
  }

  createBureau(bureauData: CreateBureauRequest): Observable<ApiResponse<{ bureau: Bureau }>> {
    return this.http.post<ApiResponse<{ bureau: Bureau }>>(
      `${this.API_URL}/register/bureau`,
      bureauData,
      { headers: this.getHeaders() }
    );
  }

  // Gestion des utilisateurs
  createUser(userData: CreateUserRequest): Observable<ApiResponse<{ user: any }>> {
    return this.http.post<ApiResponse<{ user: any }>>(
      `${this.API_URL}/register/user`,
      userData,
      { headers: this.getHeaders() }
    );
  }

  // Validation des données
  validateBureauCode(code: string): boolean {
    return /^[A-Z0-9]{3,20}$/.test(code);
  }

  validateLicenseNumber(licenseNumber: string): boolean {
    return /^[A-Z0-9\-]{5,50}$/.test(licenseNumber);
  }

  validateEmail(email: string): boolean {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  }

  validatePhone(phone: string): boolean {
    const phoneRegex = /^[\+]?[0-9\s\-\(\)]{8,20}$/;
    return phoneRegex.test(phone);
  }
}
