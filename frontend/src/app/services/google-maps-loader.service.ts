import { Injectable } from '@angular/core';
import { environment } from 'src/environments/environment';

declare global {
  interface Window {
    google?: typeof google;
  }
}

@Injectable({ providedIn: 'root' })
export class GoogleMapsLoaderService {
  private loadPromise: Promise<void> | null = null;

  get isLoaded(): boolean {
    return typeof window !== 'undefined'
      && !!window.google
      && !!window.google.maps;
  }

  load(libraries: string[] = ['places']): Promise<void> {
    if (this.isLoaded) {
      return Promise.resolve();
    }

    if (this.loadPromise) {
      return this.loadPromise;
    }

    this.loadPromise = new Promise<void>((resolve, reject) => {
      const existing = document.querySelector<HTMLScriptElement>('script[data-google-maps-loader]');
      if (existing) {
        existing.addEventListener('load', () => resolve());
        existing.addEventListener('error', () => {
          this.loadPromise = null;
          reject(new Error('No se pudo cargar Google Maps'));
        });
        return;
      }

      const script = document.createElement('script');
      const libs = libraries.length ? `&libraries=${libraries.join(',')}` : '';
      script.src = `https://maps.googleapis.com/maps/api/js?key=${environment.googleMapsApiKey}${libs}`;
      script.async = true;
      script.defer = true;
      script.dataset['googleMapsLoader'] = '1';
      script.onload = () => resolve();
      script.onerror = () => {
        this.loadPromise = null;
        reject(new Error('No se pudo cargar Google Maps'));
      };
      document.head.appendChild(script);
    });

    return this.loadPromise;
  }
}
