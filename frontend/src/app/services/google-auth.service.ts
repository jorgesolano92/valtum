import { Injectable } from '@angular/core';
import { environment } from 'src/environments/environment';

type GoogleOAuth2 = {
  accounts: {
    oauth2: {
      initCodeClient: (config: {
        client_id: string;
        scope: string;
        ux_mode?: string;
        callback: (response: { code?: string; error?: string }) => void;
        error_callback?: (error: unknown) => void;
      }) => { requestCode: () => void };
    };
  };
};

@Injectable({ providedIn: 'root' })
export class GoogleAuthService {
  private scriptLoading: Promise<void> | null = null;

  get clientId(): string {
    return (environment as { googleClientId?: string }).googleClientId || '';
  }

  get enabled(): boolean {
    return !!this.clientId;
  }

  private get g(): GoogleOAuth2 | undefined {
    return (window as unknown as { google?: GoogleOAuth2 }).google;
  }

  load(): Promise<void> {
    if (!this.enabled) {
      return Promise.reject(new Error('Google Sign-In no configurado'));
    }
    if (this.g?.accounts?.oauth2) {
      return Promise.resolve();
    }
    if (this.scriptLoading) {
      return this.scriptLoading;
    }
    this.scriptLoading = new Promise((resolve, reject) => {
      const existing = document.querySelector('script[data-google-gis]');
      if (existing) {
        existing.addEventListener('load', () => resolve());
        existing.addEventListener('error', () => reject(new Error('Google GIS load error')));
        return;
      }
      const script = document.createElement('script');
      script.src = 'https://accounts.google.com/gsi/client';
      script.async = true;
      script.defer = true;
      script.dataset['googleGis'] = '1';
      script.onload = () => resolve();
      script.onerror = () => reject(new Error('Google GIS load error'));
      document.head.appendChild(script);
    });
    return this.scriptLoading;
  }

  /**
   * Abre el popup de Google y resuelve con el authorization code.
   * Usamos botón propio a ancho completo (el renderButton oficial max 400px).
   */
  requestAuthCode(): Promise<string> {
    return this.load().then(
      () =>
        new Promise<string>((resolve, reject) => {
          const api = this.g?.accounts?.oauth2;
          if (!api) {
            reject(new Error('Google OAuth no disponible'));
            return;
          }
          const client = api.initCodeClient({
            client_id: this.clientId,
            scope: 'openid email profile',
            ux_mode: 'popup',
            callback: (response) => {
              if (response?.code) {
                resolve(response.code);
              } else {
                reject(new Error(response?.error || 'Login Google cancelado'));
              }
            },
            error_callback: (err) => reject(err || new Error('Login Google falló')),
          });
          client.requestCode();
        })
    );
  }
}
