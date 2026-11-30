import { Component, OnDestroy, OnInit, ViewChild } from '@angular/core';
import { MatPaginator } from '@angular/material/paginator';
import { MediaChange, MediaObserver } from '@ngbracket/ngx-layout';
import { Subscription } from 'rxjs';
import { debounceTime, distinctUntilChanged, filter, map } from 'rxjs/operators';
import { Settings, AppSettings } from '../../app.settings';
import { AppService } from '../../app.service';
import { Pagination } from '../../app.models';
import { DomHandlerService } from 'src/app/dom-handler.service';
import { PublicService } from 'src/app/api/public.service';
import { DomSanitizer, SafeHtml } from '@angular/platform-browser';
import { brand } from 'src/app/core/brand/brand';

@Component({
  selector: 'app-blog',
  templateUrl: './blog.component.html',
  styleUrl: './blog.component.scss'
})
export class BlogComponent implements OnInit, OnDestroy {

  @ViewChild('sidenav') sidenav: any;
  public sidenavOpen: boolean = true;
  @ViewChild(MatPaginator) paginator: MatPaginator;
  public blog: any[] = [];
  public viewType: string = 'grid';
  public viewCol: number = 33.3;
  public count: number = 12;
  public sort: string;
  public searchFields: any;
  public removedSearchField: string | null;
  public pagination: Pagination = new Pagination(1, this.count, null, 2, 0, 0);
  public message: string | null;
  public loading = true;
  public watcher: Subscription;
  public searchQuery = '';
  readonly brand = brand;

  get filteredBlog(): any[] {
    const q = (this.searchQuery || '').trim().toLowerCase();
    if (!q) {
      return this.blog || [];
    }
    return (this.blog || []).filter((post) => {
      const title = String(post?.title || '').toLowerCase();
      const content = String(post?.content || '').replace(/<[^>]+>/g, ' ').toLowerCase();
      return title.includes(q) || content.includes(q);
    });
  }

  get featured(): any | null {
    return this.filteredBlog?.[0] || null;
  }

  get gridPosts(): any[] {
    return this.filteredBlog?.slice(1) || [];
  }

  postImage(post: any): string | null {
    return post?.image || post?.cover || post?.thumbnail || post?.featured_image || null;
  }

  public settings: Settings;
  constructor(
    public appSettings: AppSettings,
    public appService: AppService,
    public mediaObserver: MediaObserver,
    public publicService: PublicService,
    private domHandlerService: DomHandlerService,
    private sanitizer: DomSanitizer
  ) {
    this.settings = this.appSettings.settings;
    this.watcher = mediaObserver.asObservable()
      .pipe(filter((changes: MediaChange[]) => changes.length > 0), map((changes: MediaChange[]) => changes[0]))
      .subscribe((change: MediaChange) => {
        if (change.mqAlias == 'xs') {
          this.sidenavOpen = false;
          this.viewCol = 100;
        } else if (change.mqAlias == 'sm') {
          this.sidenavOpen = false;
          this.viewCol = 50;
        } else if (change.mqAlias == 'md') {
          this.viewCol = 50;
          this.sidenavOpen = true;
        } else {
          this.viewCol = 33.3;
          this.sidenavOpen = true;
        }
      });
  }

  ngOnInit() {
    this.getPosts();
  }

  ngOnDestroy() {
    this.watcher.unsubscribe();
  }

  public getPosts() {
    this.loading = true;
    this.publicService.blogList().subscribe({
      next: (data) => {
        const list = data?.response || [];
        this.loading = false;
        if (!list.length) {
          this.blog = [];
          this.pagination = new Pagination(1, this.count, null, 2, 0, 0);
          this.message = 'Pronto publicaremos novedades aquí.';
        } else {
          this.blog = list;
          this.message = null;
        }
      },
      error: () => {
        this.loading = false;
        this.blog = [];
        this.message = 'No se pudieron cargar las entradas del blog.';
      }
    });
  }

  excerpt(html: string | null | undefined): string {
    if (!html) {
      return '';
    }
    const text = String(html).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    return text.length > 160 ? text.slice(0, 160) + '…' : text;
  }

  formatDate(value: string | null | undefined): string {
    if (!value) {
      return '';
    }
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) {
      return String(value);
    }
    return d.toLocaleDateString('es-ES', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  }

  public resetPagination() {
    if (this.paginator) {
      this.paginator.pageIndex = 0;
    }
    this.pagination = new Pagination(1, this.count, null, null, this.pagination.total, this.pagination.totalPages);
  }

  public filterData(data) {
    return this.appService.filterData(data, this.searchFields, this.sort, this.pagination.page, this.pagination.perPage);
  }

  public searchClicked() {
    this.domHandlerService.winScroll(0, 0);
  }

  public searchChanged(event) {
    event.valueChanges.subscribe(() => {
      this.resetPagination();
      this.searchFields = event.value;
      setTimeout(() => {
        this.removedSearchField = null;
      });
    });
    event.valueChanges.pipe(debounceTime(500), distinctUntilChanged()).subscribe(() => {});
  }

  public removeSearchField(field) {
    this.message = null;
    this.removedSearchField = field;
  }

  public changeCount(count) {
    this.count = count;
    this.resetPagination();
  }

  public changeSorting(sort) {
    this.sort = sort;
  }

  public changeViewType(obj) {
    this.viewType = obj.viewType;
    this.viewCol = obj.viewCol;
  }

  public onPageChange(e) {
    this.pagination.page = e.pageIndex + 1;
    this.domHandlerService.winScroll(0, 0);
  }

  renderHTML(html: string): SafeHtml {
    return this.sanitizer.bypassSecurityTrustHtml(html);
  }
}
