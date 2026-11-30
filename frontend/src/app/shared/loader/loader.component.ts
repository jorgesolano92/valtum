import { Component, Input } from '@angular/core';

/** Requiere `assets/loader/valtum-loader.js`, cargado en index.html. */
@Component({
  selector: 'app-loader',
  template: `<valtum-loader [attr.aria-label]="label" [style.--valtum-loader-size]="size + 'px'"></valtum-loader>`,
  styles: [`:host { display: inline-flex; align-items: center; justify-content: center; vertical-align: middle; line-height: 0; }`]
})
export class LoaderComponent {
  @Input() size = 48;
  @Input() label = 'Cargando';
}
