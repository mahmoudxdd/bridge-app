import { inject } from '@angular/core';
import { HttpInterceptorFn, HttpErrorResponse } from '@angular/common/http';
import { catchError, throwError } from 'rxjs';
import { Router } from '@angular/router';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const router = inject(Router);

  // Ne pas ajouter le token pour les requêtes d'authentification
  if (isAuthRequest(req.url)) {
    return next(req);
  }

  // Ajouter le token JWT si disponible
  const token = getStoredToken();
  if (token) {
    req = req.clone({
      setHeaders: {
        Authorization: `Bearer ${token}`
      }
    });
  }

  return next(req).pipe(
    catchError((error: HttpErrorResponse) => {
      // Si erreur 401 (Unauthorized), rediriger vers login
      if (error.status === 401) {
        clearAuthData();
        router.navigate(['/login']);
        return throwError(() => new Error('Session expirée. Veuillez vous reconnecter.'));
      }

      return throwError(() => error);
    })
  );
};

function isAuthRequest(url: string): boolean {
  return url.includes('/auth/login') ||
         url.includes('/auth/register') ||
         url.includes('/auth/refresh') ||
         url.includes('/auth/me') ||
         url.includes('/bct/test-validate') ||
         url.includes('/bct/validate-test') ||
         url.includes('/bct/test-simple') ||
         url.includes('/monthly-declarations/test');
}

function getStoredToken(): string | null {
  return localStorage.getItem('bridge_auth_token');
}

function clearAuthData(): void {
  localStorage.removeItem('bridge_auth_token');
  localStorage.removeItem('bridge_user_data');
  localStorage.removeItem('bridge_remember_me');
}
