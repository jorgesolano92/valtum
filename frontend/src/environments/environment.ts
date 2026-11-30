// This file can be replaced during build by using the `fileReplacements` array.
// `ng build --prod` replaces `environment.ts` with `environment.prod.ts`.
// The list of file replacements can be found in `angular.json`.

import { brandConfig } from './brand.config';

export const environment = {
  production: false,
  url: '',
  apiUrl: 'http://127.0.0.1:8000/api',
  apiBase: 'http://127.0.0.1:8000/',
  googleMapsApiKey: 'AIzaSyB_C8Ha-D7hnfR7-2wNBWaqT9trD_bctxs',
  /** Client ID de Google Identity Services. Vacío = botón oculto. */
  googleClientId: '204683025370-1ksdl9f31l5omajk9ou8goeljgs8l70n.apps.googleusercontent.com',
  brand: brandConfig,
  stripe: {
    publicKey: 'pk_test_51S9VsJDUkaprMyjuCADf4mPAqxZbsk0BUnwS2ph4RuhDFqSQ03mhGeRskRA8rkGuqelBrtVpgUQC73H1gvIeg1YU00oo2uwiVy'
  }
};

/*
 * For easier debugging in development mode, you can import the following file
 * to ignore zone related error stack frames such as `zone.run`, `zoneDelegate.invokeTask`.
 *
 * This import should be commented out in production mode because it will have a negative impact
 * on performance if an error is thrown.
 */
// import 'zone.js/plugins/zone-error';  // Included with Angular CLI.
