import { brandConfig } from './brand.config';

const apiBase = brandConfig.siteUrl.replace(/\/$/, '') + '/';

export const environment = {
  production: true,
  url: '',
  apiUrl: apiBase + 'api',
  apiBase,
  googleMapsApiKey: 'AIzaSyB_C8Ha-D7hnfR7-2wNBWaqT9trD_bctxs',
  /** Client ID de Google Identity Services. Vacío = botón oculto hasta configurarlo. */
  googleClientId: '204683025370-1ksdl9f31l5omajk9ou8goeljgs8l70n.apps.googleusercontent.com',
  brand: brandConfig,
  stripe: {
    publicKey: 'pk_test_51S9VsJDUkaprMyjuCADf4mPAqxZbsk0BUnwS2ph4RuhDFqSQ03mhGeRskRA8rkGuqelBrtVpgUQC73H1gvIeg1YU00oo2uwiVy',
  },
};
