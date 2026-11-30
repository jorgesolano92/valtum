import { DOCUMENT } from '@angular/common';
import { Inject, Injectable } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { Router, NavigationEnd } from '@angular/router';
import { filter } from 'rxjs/operators';

import { environment } from '../../environments/environment';

@Injectable({ providedIn: 'root' })
export class SeoService {
  private linkCanonical: HTMLLinkElement | null = null;
  private readonly brandName = environment.brand.name;
  private readonly canonicalBase = environment.brand.siteUrl.replace(/\/$/, '');

  constructor(
    @Inject(DOCUMENT) private document: Document,
    private router: Router,
    private titleService: Title
  ) {}

  init(): void {
    this.router.events
      .pipe(filter((event): event is NavigationEnd => event instanceof NavigationEnd))
      .subscribe((event) => {
        this.updateCanonical();
        this.updateTitle(event.urlAfterRedirects);
      });
    this.updateCanonical();
    this.titleService.setTitle(this.brandName);
  }

  updateCanonical(path?: string): void {
    const canonicalPath = path ?? this.router.url.split('?')[0].split('#')[0];
    const href = `${this.canonicalBase}${canonicalPath.startsWith('/') ? canonicalPath : '/' + canonicalPath}`;

    if (!this.linkCanonical) {
      this.linkCanonical = this.document.querySelector('link[rel="canonical"]');
      if (!this.linkCanonical) {
        this.linkCanonical = this.document.createElement('link');
        this.linkCanonical.setAttribute('rel', 'canonical');
        this.document.head.appendChild(this.linkCanonical);
      }
    }

    this.linkCanonical.setAttribute('href', href);
  }

  private updateTitle(url: string): void {
    const path = (url || '/').split('?')[0].split('#')[0];
    if (path === '/' || path === '') {
      this.titleService.setTitle(this.brandName);
      return;
    }
    const segment = path.split('/').filter(Boolean)[0] || '';
    const label = segment
      .replace(/[-_]/g, ' ')
      .replace(/\b\w/g, (c) => c.toUpperCase());
    this.titleService.setTitle(label ? `${this.brandName} | ${label}` : this.brandName);
  }
}
