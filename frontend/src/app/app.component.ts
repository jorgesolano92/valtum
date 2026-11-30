import { brand } from 'src/app/core/brand/brand';
import { Component, HostListener, ViewEncapsulation } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { Settings, AppSettings } from './app.settings';
import { Router, NavigationEnd } from '@angular/router';
import { TranslateService } from '@ngx-translate/core';
import { DomHandlerService } from './dom-handler.service';
import { UserService } from './api/user.service';

@Component({
  selector: 'app-root',
  templateUrl: './app.component.html',
  styleUrls: ['./app.component.scss'],
  encapsulation: ViewEncapsulation.None,
})
export class AppComponent {
  readonly brand = brand;

  @HostListener('window:beforeunload', [ '$event' ])
  beforeUnloadHandler(event) {
    localStorage.removeItem('popupofertas');
  }

  public settings: Settings;
  constructor(public appSettings:AppSettings,
              public router: Router,
              public userService: UserService,
              public translate: TranslateService,
              private domHandlerService: DomHandlerService,
              private titleService: Title){
    this.settings = this.appSettings.settings;
    translate.addLangs(['es','en','de','fr','ru','tr']);
    translate.setDefaultLang('es');
    translate.use('es');
    this.checkIfUserAuthenticated();
  }

  checkIfUserAuthenticated() {
    const token = this.userService.getToken();
    if (token) {

      this.userService.setAuthToken(token);
    }
  }

  ngAfterViewInit(){
    this.router.events.subscribe(event => {
      if (event instanceof NavigationEnd) {
        this.domHandlerService.winScroll(0, 0);
      }
    });
  }

  ngOnInit(): void {
    this.applyBrandChrome();
    this.inicializarControlCookies();
  }

  private applyBrandChrome(): void {
    if (typeof document === 'undefined') return;

    this.titleService.setTitle(brand.name);

    const root = document.documentElement;
    if (brand.primaryColor) {
      root.style.setProperty('--brand-primary', brand.primaryColor);
    }
    if (brand.accentColor) {
      root.style.setProperty('--brand-accent', brand.accentColor);
    }

    const preloaderLabel = document.getElementById('preloader-label');
    if (preloaderLabel && brand.preloaderLabel) {
      preloaderLabel.textContent = brand.preloaderLabel;
    }

    if (brand.favicon) {
      const icon = document.querySelector("link[rel*='icon']") as HTMLLinkElement | null;
      if (icon) {
        icon.href = brand.favicon;
        if (brand.favicon.endsWith('.png')) {
          icon.type = 'image/png';
        }
      }
    }

    if (brand.elfsightEnabled) {
      this.loadScriptOnce('https://static.elfsight.com/platform/platform.js', 'brand-elfsight');
    }
  }

  private loadScriptOnce(src: string, id: string): void {
    if (document.getElementById(id)) return;
    const s = document.createElement('script');
    s.id = id;
    s.src = src;
    s.async = true;
    document.body.appendChild(s);
  }

  cookieAcceptAll(): void {
    (window as any).brandCookies?.acceptAll();
  }

  cookieRejectAll(): void {
    (window as any).brandCookies?.rejectAll();
  }

  cookieOpenSettings(): void {
    (window as any).brandCookies?.openSettings();
  }

  cookieSaveSelection(): void {
    (window as any).brandCookies?.saveSelection();
  }

  private inicializarControlCookies(): void {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;

    const slug = brand.slug;
    const COOKIE_NAME = `${slug}_cookie_consent`;
    const COOKIE_ATTR = `data-${slug}-cookie`;
    const MAX_AGE = 60 * 60 * 24 * 180;
    let analyticsInjected = false;
    let marketingInjected = false;

    const readConsent = () => {
      try {
        const m = document.cookie.match(new RegExp('(?:^|; )' + COOKIE_NAME + '=([^;]*)'));
        if (!m) return null;
        return JSON.parse(decodeURIComponent(m[1]));
      } catch (e) { return null; }
    };

    const writeConsent = (obj: any) => {
      try {
        obj.ts = Date.now();
        document.cookie = COOKIE_NAME + '=' + encodeURIComponent(JSON.stringify(obj)) +
          ';path=/;max-age=' + MAX_AGE + ';SameSite=Lax';
      } catch (e) {}
    };

    const banner = () => document.getElementById('brand-cookie-banner');
    const modal = () => document.getElementById('brand-cookie-modal');
    const showBanner = () => {
      const b = banner();
      if (b) b.style.setProperty('display', 'block');
    };
    const hideBanner = () => { const b = banner(); if (b) b.style.display = 'none'; };

    const showModal = () => {
      const c = readConsent() || {};
      const t = document.getElementById('brand-cat-tecnicas') as HTMLInputElement;
      if (t) t.checked = true; // siempre activas
      const a = document.getElementById('brand-cat-analytics') as HTMLInputElement;
      if (a) a.checked = !!c.analytics;
      const m = document.getElementById('brand-cat-marketing') as HTMLInputElement;
      if (m) m.checked = !!c.marketing;
      const md = modal();
      if (md) md.style.display = 'flex';
    };
    const hideModal = () => { const md = modal(); if (md) md.style.display = 'none'; };

    const injectAnalytics = () => {
      if (analyticsInjected || !brand.gtmId) return;
      analyticsInjected = true;
      const gtagJs = document.createElement('script');
      gtagJs.async = true;
      gtagJs.src = `https://www.googletagmanager.com/gtag/js?id=${brand.gtmId}`;
      gtagJs.setAttribute(COOKIE_ATTR, 'analytics');
      document.head.appendChild(gtagJs);
      const gtagConfig = document.createElement('script');
      gtagConfig.setAttribute(COOKIE_ATTR, 'analytics');
      gtagConfig.text = `window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', '${brand.gtmId}');`;
      document.head.appendChild(gtagConfig);
    };

    const injectMarketing = () => {
      if (marketingInjected || !brand.overtrackingId) return;
      marketingInjected = true;
      const pixel = document.createElement('script');
      pixel.async = true;
      pixel.src = `https://overtracking.com/p/${brand.overtrackingId}`;
      pixel.setAttribute(COOKIE_ATTR, 'marketing');
      document.head.appendChild(pixel);
    };

    const applyConsent = (consent: any) => {
      try {
        if (consent?.analytics) injectAnalytics();
        if (consent?.marketing) injectMarketing();
        document.dispatchEvent(new CustomEvent('brandCookieConsent', { detail: consent }));
      } catch (err) { console.warn('Error aplicando scripts de cookies:', err); }
    };

    (window as any).brandCookies = {
      acceptAll: () => {
        const c = { tecnicas: true, analytics: true, marketing: true };
        writeConsent(c); hideModal(); hideBanner(); applyConsent(c);
      },
      rejectAll: () => {
        const c = { tecnicas: true, analytics: false, marketing: false };
        writeConsent(c); hideModal(); hideBanner(); applyConsent(c);
      },
      saveSelection: () => {
        const a = document.getElementById('brand-cat-analytics') as HTMLInputElement;
        const m = document.getElementById('brand-cat-marketing') as HTMLInputElement;
        const c = {
          tecnicas: true,
          analytics: !!(a && a.checked),
          marketing: !!(m && m.checked),
        };
        writeConsent(c); hideModal(); hideBanner(); applyConsent(c);
      },
      openSettings: () => { showModal(); },
      reset: () => { document.cookie = COOKIE_NAME + '=;path=/;max-age=0'; location.reload(); }
    };

    document.addEventListener('click', (e: MouseEvent) => { if (e.target === modal()) hideModal(); });
    document.addEventListener('keydown', (e: KeyboardEvent) => { if (e.key === 'Escape') hideModal(); });

    setTimeout(() => {
      const c = readConsent();
      if (c) { applyConsent(c); } else { showBanner(); }
    }, 600);
  }
}
