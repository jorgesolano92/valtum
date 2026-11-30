import { Menu } from './menu.model';

/**
 * Ventas: Cesión, Subasta, REOs, NPLs.
 * Servicio integral: página de packs / gestión.
 */
export const horizontalMenuItems = [
    new Menu (30, 'Ventas', null, null, null, true, 0),
      new Menu (24, 'Cesión de remate', '/cesion-de-remate', null, null, false, 30),
      new Menu (22, 'Subasta concursal', '/subastas-concursales', null, null, false, 30),
      new Menu (23, 'REOs', '/reos-okupados', null, null, false, 30),
      new Menu (25, "NPL's", '/npls', null, null, false, 30),
    new Menu (90, 'Academy', '/academy', null, null, false, 0),
    new Menu (40, 'Servicio integral', '/servicio-integral', null, null, false, 0),
    new Menu (64, 'Actualidad', '/blog', null, null, false, 0),
    new Menu (70, 'Contacto', '/contacto', null, null, false, 0),
]

export const verticalMenuItems = [
    new Menu (30, 'Ventas', null, null, null, true, 0),
      new Menu (24, 'Cesión de remate', '/cesion-de-remate', null, null, false, 30),
      new Menu (22, 'Subasta concursal', '/subastas-concursales', null, null, false, 30),
      new Menu (23, 'REOs', '/reos-okupados', null, null, false, 30),
      new Menu (25, "NPL's", '/npls', null, null, false, 30),
    new Menu (90, 'Academy', '/academy', null, null, false, 0),
    new Menu (40, 'Servicio integral', '/servicio-integral', null, null, false, 0),
    new Menu (64, 'Actualidad', '/blog', null, null, false, 0),
    new Menu (70, 'Contacto', '/contacto', null, null, false, 0),
    new Menu (80, 'Acceder', '/login', null, null, false, 0),
    new Menu (81, 'Registrarse', '/register', null, null, false, 0),
]
