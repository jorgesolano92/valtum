/**
 * Marca activa del build.
 *
 * Perfiles disponibles:
 * - `./brands/oportunalia` → Oportunalia (default)
 * - `./brands/valtum` → Valtum Activos
 *
 * Para activar Valtum: cambia el import de abajo.
 * Logo Valtum: `src/assets/images/logos/logo.png` (sustituible sin recompilar paths).
 */
// import { oportunaliaBrand } from './brands/oportunalia';
import { valtumBrand } from './brands/valtum';

// export const brandConfig = oportunaliaBrand;
export const brandConfig = valtumBrand;
