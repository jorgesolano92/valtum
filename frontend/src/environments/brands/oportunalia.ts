/**
 * Perfil de marca: Oportunalia (default histórico).
 */
export const oportunaliaBrand = {
  name: 'Oportunalia',
  slug: 'oportunalia',
  legalName: 'OPORTUNALIA ACTIVOS, S.L.',
  siteUrl: 'https://oportunalia.com',
  host: 'oportunalia.com',
  publicEmail: 'info@oportunalia.com',
  privacyEmail: 'protecciondatos@oportunalia.com',
  phone: '(+34) 911 25 45 30',
  address: 'C/ General Cabrera, 11, 28020 (Madrid).',
  cif: 'B88524988',
  /** Texto de inscripción en el Registro Mercantil (vacío si no aplica). */
  registryMercantil: 'Madrid, Tomo 39843, Libro 0, Folio 139, Sección 8, Hoja M-707875, Inscripción 1ª',
  tagline: 'Plataforma de oportunidades inmobiliarias',
  /** UI academia: {{ brand.name }}_academy */
  academyLabel: 'Oportunalia_academy',
  academySlug: 'oportunalia_academy',
  academyLogoFile: 'logo_academy.png',
  /** Relativo a assets/timeline/ */
  timelineLogoFile: 'oportunalia.svg',
  preloaderLabel: 'Oportunalia',
  linkedin: 'https://www.linkedin.com/company/oportunalia-activos/',
  instagram: 'https://www.instagram.com/activos.oportunalia/',
  whatsapp: 'https://wa.me/34697866192',
  bankName: 'BANCO SANTANDER S.A.',
  bankIban: 'ES45-0049-1811-3028-1050-4470',
  bankSwift: 'BSCHESMM',
  bankNameDeposit: 'BBVA',
  bankIbanDeposit: 'ES80-0182-2487-7202-0188-4132',
  logoFile: 'logo-oportunalia.png',
  markFile: '' as string,
  favicon: 'favicon.ico',
  /** Banner de cabecera (app-header-image) */
  headerImage: 'assets/images/header/3.png',
  aboutTitle: '¿Qué es Oportunalia?',
  aboutParagraphs: [
    'Oportunalia es una plataforma de oportunidades inmobiliarias especializada en la gestión de subastas, cesiones de remate y ventas de todo tipo de activos procedentes de bancos, con precios muy atractivos. Ofreciendo agilidad, publicidad, transparencia y acompañamiento durante todo el proceso.',
    'A través de Oportunalia podrás comprar a precios muy competitivos y obtener un alto rendimiento en tu inversión.',
  ],
  homeVideo: '/assets/home/video_home_oportunalia.mp4',
  pressLinks: [
    {
      name: 'idealista',
      image: 'assets/images/clients/idealista.png',
      url: 'https://www.idealista.com/news/inmobiliario/vivienda/2022/11/02/799933-del-boe-a-tu-smartphone-oportunalia-lleva-el-proceso-de-subastas-hipotecarias-al',
    },
    {
      name: 'lawyer',
      image: 'assets/images/clients/lawyer.png',
      url: 'https://www.lawyerpress.com/2023/01/26/oportunalia-integra-los-activos-concursales-de-asemar/',
    },
    {
      name: 'opress',
      image: 'assets/images/clients/opress.png',
      url: 'https://officialpress.es/oportunalia/',
    },
    {
      name: 'vanguardia',
      image: 'assets/images/clients/vanguardia.png',
      url: 'https://www.lavanguardia.com/economia/bolsillo/20221208/8633292/hacienda-agencia-tributaria-subasta-web-pisos-baratos-barcelona-madrid.html',
    },
    {
      name: 'sanse',
      image: 'assets/images/clients/sanse.png',
      url: 'https://www.diariodesanse.com/2025/02/12/oportunalia-la-plataforma-inmobiliaria-que-esta-revolucionando-el-mercado-con-casas-de-hasta-el-50-de-descuento/',
    },
  ],
  partnerLinks: [
    {
      name: 'fotocasa',
      image: 'assets/images/clients/fotocasa2.png',
      url: 'https://www.fotocasa.es/es/comprar/inmuebles/espana/todas-las-zonas/l?clientId=9202771974290&text=oportunalia',
    },
    {
      name: 'idealista',
      image: 'assets/images/clients/idealista.svg',
      url: 'https://www.idealista.com/pro/oportunalia/venta-viviendas/',
    },
  ],
  theme: 'blue',
  primaryColor: '#292c63',
  accentColor: '#21B6B0',
  gtmId: 'G-R0R01NFWG6',
  overtrackingId: '8J2YDZfiRHuY7CgZ',
  elfsightEnabled: true,
  features: {
    academy: true,
    stripe: true,
    pipedrive: true,
  },
};

export type BrandConfig = typeof oportunaliaBrand;
