import type { BrandConfig } from './oportunalia';

/**
 * Perfil de marca: Valtum Activos.
 * Logo: `assets/images/logos/logo.png`.
 * Icono “V”: `assets/icono-valtum.png` / `images/logos/icono-valtum.png`.
 */
export const valtumBrand: BrandConfig = {
  name: 'Valtum Activos',
  slug: 'valtum',
  legalName: 'VALTUM ACTIVOS, S.L.',
  // Producción
  siteUrl: 'https://valtumactivos.com',
  host: 'valtumactivos.com',
  publicEmail: 'info@valtumactivos.com',
  privacyEmail: 'protecciondatos@valtumactivos.com',
  phone: '',
  address: '',
  cif: '',
  registryMercantil: 'Hoja M-901665, IRUS: 1000481530246, Folio electrónico, Inscripción 1',
  tagline: 'Activos hoy. Valor mañana',
  academyLabel: 'Academy',
  academySlug: 'valtum_academy',
  academyLogoFile: 'images/logos/logo.png',
  timelineLogoFile: '',
  preloaderLabel: 'Valtum',
  linkedin: '',
  instagram: '',
  whatsapp: '',
  bankName: 'Abanca',
  bankIban: 'ES35 2080 3505 3530 4007 5240',
  bankSwift: 'CAGLESMMXXX',
  bankNameDeposit: 'Abanca',
  bankIbanDeposit: 'ES35 2080 3505 3530 4007 5240',
  logoFile: 'logo.png',
  markFile: 'icono-valtum.png',
  favicon: 'assets/icono-valtum.png',
  headerImage: 'assets/images/header/valtum.jpg',
  aboutTitle: '¿Qué es Valtum Activos?',
  aboutParagraphs: [
    'Valtum Activos es una plataforma especializada en la comercialización de activos inmobiliarios y oportunidades de inversión seleccionadas, procedentes de entidades financieras, concursos de acreedores y otros operadores profesionales.',
    'Ofrecemos acceso a subastas, cesiones de remate y operaciones singulares, bajo un modelo basado en la selección de activos, transparencia, agilidad y acompañamiento especializado durante todo el proceso de adquisición.',
    'En Valtum Activos identificamos oportunidades con potencial y facilitamos su acceso a inversores y compradores que buscan activos de calidad en condiciones competitivas, con una gestión profesional de principio a fin.',
  ],
  homeVideo: '',
  pressLinks: [],
  partnerLinks: [],
  theme: 'blue',
  primaryColor: '#1D2532',
  accentColor: '#B0946A',
  gtmId: '',
  overtrackingId: '',
  elfsightEnabled: false,
  features: {
    academy: true,
    stripe: true,
    pipedrive: false,
  },
};
