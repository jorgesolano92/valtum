import { Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AppService } from 'src/app/app.service';
import { Post } from 'src/app/app.models';
import { DomSanitizer, SafeHtml } from '@angular/platform-browser';
import { brand } from 'src/app/core/brand/brand';

@Component({
  selector: 'app-post',
  templateUrl: './post.component.html',
  styleUrl: './post.component.scss',
})
export class PostComponent implements OnInit, OnDestroy {

  private sub: any;
  public post: Post | null = null;
  public loading = true;
  readonly brand = brand;

  constructor(
    public appService: AppService,
    private sanitizer: DomSanitizer,
    private activatedRoute: ActivatedRoute
  ) { }

  ngOnInit() {
    this.sub = this.activatedRoute.params.subscribe(params => {
      this.getPostById(params['id']);
    });
  }

  ngOnDestroy() {
    this.sub?.unsubscribe();
  }

  getPostById(id: string | number) {
    this.loading = true;
    this.post = null;
    this.appService.getPostById(id).subscribe({
      next: ({ response }) => {
        this.post = response;
        this.loading = false;
      },
      error: () => {
        this.post = null;
        this.loading = false;
      }
    });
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

  renderHTML(html: string): SafeHtml {
    return this.sanitizer.bypassSecurityTrustHtml(html || '');
  }
}
