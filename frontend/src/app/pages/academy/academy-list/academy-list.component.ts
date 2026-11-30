import { brand } from 'src/app/core/brand/brand';
import { Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { AcademyService } from '../../../api/academy.service';
import { GlobalConstants } from '../../../global-constants';
import { UserService } from '../../../api/user.service';
import { AppService } from '../../../app.service';
import { GoogleAuthService } from '../../../services/google-auth.service';

export type AcademyAudience = 'investors' | 'legal';

@Component({
  selector: 'app-academy-list',
  templateUrl: './academy-list.component.html',
  styleUrls: ['./academy-list.component.scss']
})
export class AcademyListComponent implements OnInit, OnDestroy {
  readonly brand = brand;

  /** Categorías del mockup Valtum (se comparan contra los tags reales del curso). */
  readonly defaultCategories: string[] = [
    'Fundamentos',
    'Subastas concursales',
    'Cesiones de remate',
    'REOs ocupados',
    "NPL's"
  ];

  /** Ruta recomendada (hero). */
  readonly recommendedPath = [
    { title: 'Primeros pasos', duration: '45 min', done: true },
    { title: 'Leer una nota simple', duration: '30 min', done: true },
    { title: 'Subastas concursales', duration: '1 h 20 min', done: true },
    { title: 'Sesión con un asesor', duration: '20 min', done: false }
  ];

  readonly howItWorks = [
    {
      title: 'Elija un curso',
      text: 'Empiece por la ruta recomendada o vaya directo al tipo de inversión que le interesa.'
    },
    {
      title: 'Avance a su ritmo',
      text: 'Lecciones cortas, en vídeo y texto, con casos reales de operaciones.'
    },
    {
      title: 'Aplíquelo con un asesor',
      text: 'Cuando esté listo, revisamos con usted una oportunidad concreta.'
    }
  ];

  readonly faqs = [
    {
      q: '¿Los cursos son gratuitos?',
      a: 'Sí. Todos los cursos de la Academy son gratuitos y abiertos.',
      open: true
    },
    {
      q: '¿Necesito registrarme para verlos?',
      a: 'No. El registro con email o Google sirve para guardar su progreso y recibir aviso de los cursos nuevos.',
      open: false
    },
    {
      q: '¿Quién imparte los cursos?',
      a: 'El equipo jurídico de Valtum Activos, el mismo que acompaña a nuestros inversores en cada operación.',
      open: false
    }
  ];

  public audience: AcademyAudience = 'investors';

  public courses: any[] = [];
  public filteredCourses: any[] = [];
  public paginatedCourses: any[] = [];
  public loading = true;
  public tags: any[] = [];
  public categories: string[] = [...this.defaultCategories];
  public activeCategory: string | null = null; // null = Todos
  public selectedTags: string[] = [];
  public searchTerm: string = '';
  public sortCriteria: string = 'default';
  public sortOrder: string = 'asc';
  public priceFilter: string = 'all';
  public currentPage: number = 1;
  public itemsPerPage: number = 12;
  public totalPages: number = 1;

  public googleLoading = false;

  private searchTimer: any = null;
  private querySub?: Subscription;

  constructor(
    public router: Router,
    public route: ActivatedRoute,
    public academyService: AcademyService,
    public userService: UserService,
    public appService: AppService,
    private googleAuth: GoogleAuthService
  ) { }

  ngOnInit(): void {
    this.querySub = this.route.queryParamMap.subscribe(params => {
      this.audience = params.get('audience') === 'legal' ? 'legal' : 'investors';
    });

    // Verificar y vincular automáticamente con la academia si el usuario está logueado en Oportunalia
    this.autoLinkWithAcademy();
    this.loadCourses();
    this.loadTags();
  }

  ngOnDestroy(): void {
    this.querySub?.unsubscribe();
    if (this.searchTimer) {
      clearTimeout(this.searchTimer);
    }
  }

  get heroSubtitle(): string {
    if (this.audience === 'legal') {
      return 'Cursos gratuitos impartidos por nuestro equipo jurídico, pensados también para profesionales del derecho. Cada tipo de inversión, explicado paso a paso y con casos reales.';
    }
    return 'Cursos gratuitos impartidos por nuestro equipo jurídico. Cada tipo de inversión, explicado paso a paso y con casos reales.';
  }

  get heroTitle(): string {
    return 'Aprenda a invertir con criterio antes de su primera operación';
  }

  autoLinkWithAcademy(): void {
    const oportunaliaToken = this.userService.getToken();

    if (!oportunaliaToken) {
      return; // No hay usuario de {{ brand.name }} logueado
    }

    // Si ya tiene token de academia, no hacer nada
    if (this.academyService.isAuthenticated()) {
      return;
    }

    // Verificar si el usuario existe en la academia y vincular automáticamente
    this.academyService.checkOportunaliaUser(oportunaliaToken).subscribe(
      (response: any) => {
        if (response.code === 200 && response.response) {
          // Si ya está registrado, guardar token de academia automáticamente
          if (response.response.already_registered && response.response.token) {
            localStorage.setItem('academy_token', response.response.token);
            if (response.response.student) {
              localStorage.setItem('academy_student', JSON.stringify(response.response.student));
            }
            // Vinculación automática completada silenciosamente
          }
          // Si no está registrado, no hacer nada (se registrará cuando acceda a login/register)
        }
      },
      (error: any) => {
        // Error al verificar, no hacer nada (no es crítico)
        console.log('No se pudo verificar vinculación con academia:', error);
      }
    );
  }

  loadCourses(): void {
    this.loading = true;
    const params: any = {};
    if (this.selectedTags.length > 0) {
      params.tags = this.selectedTags.join(',');
    }
    if (this.searchTerm) {
      params.search = this.searchTerm;
    }
    if (this.sortCriteria && this.sortCriteria !== 'default') {
      params.order_by = this.sortCriteria;
      params.order = this.sortOrder;
    }

    this.academyService.getCourses(params).subscribe(
      (response: any) => {
        if (response.code === 200) {
          let courses = response.response?.data || response.response || [];

          // Aplicar filtro por precio en el frontend
          courses = this.applyPriceFilter(courses);

          // Aplicar ordenamiento en el frontend si es necesario
          if (this.sortCriteria !== 'default') {
            courses = this.applySorting(courses);
          }

          // Construir URLs completas para thumbnails
          this.courses = courses.map(course => ({
            ...course,
            thumbnail_url: course.thumbnail_path ? this.getFileUrl(course.thumbnail_path) : null
          }));

          this.refreshCategories();
          // Aplicar filtro de categoría + paginación
          this.applyCategoryFilter();
        }
        this.loading = false;
      },
      (error: any) => {
        console.error('Error al cargar cursos:', error);
        this.loading = false;
      }
    );
  }

  applyPriceFilter(courses: any[]): any[] {
    if (this.priceFilter === 'all') {
      return courses;
    }

    return courses.filter(course => {
      if (this.priceFilter === 'free') {
        return course.is_free === true;
      }
      if (this.priceFilter === 'paid') {
        return course.is_free === false;
      }

      const price = course.price || 0;
      switch (this.priceFilter) {
        case '0-50':
          return price >= 0 && price <= 50;
        case '50-100':
          return price > 50 && price <= 100;
        case '100-200':
          return price > 100 && price <= 200;
        case '200+':
          return price > 200;
        default:
          return true;
      }
    });
  }

  applySorting(courses: any[]): any[] {
    const sorted = [...courses];
    const order = this.sortOrder === 'asc' ? 1 : -1;

    sorted.sort((a, b) => {
      let valueA, valueB;

      switch (this.sortCriteria) {
        case 'antiquity':
          valueA = new Date(a.created_at || 0).getTime();
          valueB = new Date(b.created_at || 0).getTime();
          break;
        case 'rating':
          valueA = a.average_rating || 0;
          valueB = b.average_rating || 0;
          break;
        case 'views':
          valueA = a.views_count || 0;
          valueB = b.views_count || 0;
          break;
        case 'price':
          valueA = a.is_free ? 0 : (a.price || 0);
          valueB = b.is_free ? 0 : (b.price || 0);
          break;
        default:
          return 0;
      }

      if (valueA < valueB) return -1 * order;
      if (valueA > valueB) return 1 * order;
      return 0;
    });

    return sorted;
  }

  onSortChange(): void {
    this.currentPage = 1; // Reset a la primera página cuando cambia el orden
    this.loadCourses();
  }

  onPriceFilterChange(): void {
    this.currentPage = 1; // Reset a la primera página cuando cambia el filtro
    this.loadCourses();
  }

  loadTags(): void {
    this.academyService.getTags().subscribe(
      (response: any) => {
        if (response.code === 200) {
          // El backend devuelve un array de strings, convertimos a objetos con tag_name
          const tagNames = response.response || [];
          this.tags = tagNames
            .filter((tag: string) => tag && tag.trim() !== '') // Filtrar tags vacíos
            .map((tag: string) => ({ tag_name: tag.trim() })); // Convertir a objetos
          this.refreshCategories();
        }
      },
      (error: any) => {
        console.error('Error al cargar tags:', error);
      }
    );
  }

  /** Chips = categorías del mockup + cualquier tag real que no coincida con ellas. */
  private refreshCategories(): void {
    const known = new Set(this.defaultCategories.map(c => this.normalize(c)));
    const extra: string[] = [];
    this.tags.forEach(t => {
      const name = t.tag_name;
      const key = this.normalize(name);
      if (!known.has(key)) {
        known.add(key);
        extra.push(name);
      }
    });
    this.categories = [...this.defaultCategories, ...extra];
  }

  private normalize(value: string): string {
    return (value || '')
      .toString()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[’`´]/g, "'")
      .trim()
      .toLowerCase();
  }

  /** Nombres de tags de un curso (acepta objetos {tag_name} o strings). */
  courseTagNames(course: any): string[] {
    return (course?.tags || [])
      .map((t: any) => (typeof t === 'string' ? t : t?.tag_name))
      .filter((t: string) => !!t);
  }

  /** Categoría visible en el badge: primer tag, o "Curso" si no hay. */
  courseCategory(course: any): string {
    return course?.category || course?.category_name || this.courseTagNames(course)[0] || 'Curso';
  }

  /** "6 lecciones · 45 min · Inicial" con los campos que existan. */
  courseMeta(course: any): string {
    const parts: string[] = [];

    const lessons = course?.lessons_count ?? course?.lessons?.length ?? course?.materials_count;
    if (lessons) {
      parts.push(`${lessons} ${lessons === 1 ? 'lección' : 'lecciones'}`);
    }

    const duration = this.formatDuration(course);
    if (duration) {
      parts.push(duration);
    }

    if (course?.level) {
      parts.push(course.level);
    }

    return parts.join(' · ');
  }

  private formatDuration(course: any): string {
    if (course?.duration_label) {
      return course.duration_label;
    }
    const minutes = Number(course?.duration_minutes ?? course?.duration);
    if (!minutes || isNaN(minutes)) {
      return typeof course?.duration === 'string' ? course.duration : '';
    }
    if (minutes < 60) {
      return `${minutes} min`;
    }
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return m ? `${h} h ${m} min` : `${h} h`;
  }

  courseBlurb(course: any): string {
    return course?.short_description || course?.description || '';
  }

  onCategorySelect(category: string | null): void {
    this.activeCategory = category;
    this.currentPage = 1;
    this.applyCategoryFilter();
  }

  /** Filtro de categoría en cliente (por nombre de tag, sin acentos/mayúsculas). */
  applyCategoryFilter(): void {
    if (!this.activeCategory) {
      this.filteredCourses = this.courses;
    } else {
      const wanted = this.normalize(this.activeCategory);
      this.filteredCourses = this.courses.filter(c =>
        this.courseTagNames(c).some(t => this.normalize(t) === wanted) ||
        this.normalize(c?.category || c?.category_name) === wanted
      );
    }
    this.applyPagination();
  }

  onTagToggle(tag: string): void {
    const index = this.selectedTags.indexOf(tag);
    if (index > -1) {
      this.selectedTags.splice(index, 1);
    } else {
      this.selectedTags.push(tag);
    }
    this.currentPage = 1; // Reset a la primera página cuando cambian los tags
    this.loadCourses();
  }

  onSearch(): void {
    if (this.searchTimer) {
      clearTimeout(this.searchTimer);
      this.searchTimer = null;
    }
    this.currentPage = 1; // Reset a la primera página cuando se busca
    this.loadCourses();
  }

  onSearchInput(): void {
    if (this.searchTimer) {
      clearTimeout(this.searchTimer);
    }
    this.searchTimer = setTimeout(() => this.onSearch(), 350);
  }

  applyPagination(): void {
    // Calcular total de páginas
    this.totalPages = Math.ceil(this.filteredCourses.length / this.itemsPerPage);

    // Si la página actual es mayor que el total de páginas (por ejemplo, después de filtrar),
    // ajustar a la última página disponible o a la página 1 si no hay cursos
    if (this.currentPage > this.totalPages && this.totalPages > 0) {
      this.currentPage = this.totalPages;
    } else if (this.totalPages === 0) {
      this.currentPage = 1;
    }

    // Aplicar paginación
    const startIndex = (this.currentPage - 1) * this.itemsPerPage;
    const endIndex = startIndex + this.itemsPerPage;
    this.paginatedCourses = this.filteredCourses.slice(startIndex, endIndex);
  }

  previousPage(): void {
    if (this.currentPage > 1) {
      this.currentPage--;
      this.applyPagination();
      this.scrollToCourses();
    }
  }

  nextPage(): void {
    if (this.currentPage < this.totalPages) {
      this.currentPage++;
      this.applyPagination();
      this.scrollToCourses();
    }
  }

  private scrollToCourses(): void {
    const el = document.getElementById('academy-courses');
    if (el) {
      el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  goToCourse(courseId: number): void {
    this.router.navigate(['/academy/course', courseId]);
  }

  getFileUrl(path: string): string {
    if (!path) return '';
    return `${GlobalConstants.apiBase}${path}`;
  }

  // ---------- Hero / banner actions ----------

  onStartFree(): void {
    if (this.academyService.isAuthenticated() || this.userService.isLoggedIn) {
      this.scrollToCourses();
      return;
    }
    this.appService.openAuthModal('register', '/academy').afterClosed().subscribe((res) => {
      if (res?.authenticated) {
        this.autoLinkWithAcademy();
      }
    });
  }

  goToLogin(): void {
    this.appService.openAuthModal('login', '/academy').afterClosed().subscribe((res) => {
      if (res?.authenticated) {
        this.autoLinkWithAcademy();
      }
    });
  }

  goToMyCourses(): void {
    this.router.navigate(['/academy/my-courses']);
  }

  onCreateAccount(): void {
    this.appService.openAuthModal('register', '/academy').afterClosed().subscribe((res) => {
      if (res?.authenticated) {
        this.autoLinkWithAcademy();
      }
    });
  }

  /** Google Sign-In de la plataforma; si no está configurado, cae al login estándar. */
  onGoogleClick(): void {
    if (this.googleLoading) {
      return;
    }
    if (!this.googleAuth.enabled) {
      this.router.navigate(['/academy/login']);
      return;
    }
    this.googleLoading = true;
    this.googleAuth.requestAuthCode().then(
      (code) => {
        this.userService.loginGoogle({ code }).subscribe({
          next: ({ response }) => {
            this.userService.setAuthToken(response.token);
            this.googleLoading = false;
            this.autoLinkWithAcademy();
          },
          error: (e) => {
            this.googleLoading = false;
            this.appService.openAlertDialog(
              e?.status === 503
                ? 'Google Sign-In aún no está configurado'
                : 'No se pudo iniciar sesión con Google'
            );
          }
        });
      },
      () => {
        this.googleLoading = false;
      }
    );
  }
}
