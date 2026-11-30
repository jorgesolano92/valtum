import { environment } from '../../../environments/environment';

export const brand = environment.brand;

export function brandAbsoluteUrl(path: string = ''): string {
  const base = brand.siteUrl.replace(/\/$/, '');
  if (!path) {
    return base;
  }
  return `${base}${path.startsWith('/') ? path : '/' + path}`;
}
