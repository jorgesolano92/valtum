import { Component, OnInit, Input, ViewChild, SimpleChange } from '@angular/core';
import { SwiperDirective, SwiperConfigInterface, SwiperPaginationInterface } from 'src/app/theme/components/swiper/swiper.module';
import { Settings, AppSettings } from '../../app.settings';

import { AppService } from '../../app.service';
import { CompareOverviewComponent } from '../compare-overview/compare-overview.component';
import moment from 'moment';

import { MatSnackBar } from '@angular/material/snack-bar';

import { SnackbarComponent } from '../../custom/snackbar/snackbar.component';

@Component({
  selector: 'app-property-item',
  templateUrl: './property-item.component.html',
  styleUrls: ['./property-item.component.scss']
})
export class PropertyItemComponent implements OnInit {
  @Input() property: any;
  @Input() viewType: string = "grid";
  @Input() viewColChanged: number = 0;
  @Input() fullWidthPage: boolean = true;
  public column:number = 4;
  public title:string = "";
  // public address:string;
  @ViewChild(SwiperDirective) directiveRef: SwiperDirective;
  public config: SwiperConfigInterface = {};
  private pagination: SwiperPaginationInterface = {
    el: '.swiper-pagination',
    clickable: true
  };
  public settings: Settings;
  constructor(public appSettings:AppSettings, public appService:AppService, private snackBar: MatSnackBar) {
    this.settings = this.appSettings.settings;
  }

  ngOnInit() { }

  capitalizarTexto(texto: string): string {
    if (!texto) {
      return '';
    }
    const lower = String(texto).toLowerCase();
    // Primera letra de cada palabra en mayúscula; partículas cortas en minúscula
    // (salvo al inicio).
    return lower
      .replace(/(^|[\s\/\-–—])([\p{L}\p{N}])/gu, (_m, sep: string, ch: string) => sep + ch.toUpperCase())
      .replace(
        /(\s)(De|Del|La|Las|El|Los|Y|E|O|U|En|A|Al|Por|Para|Con|Sin)\b/g,
        (_m, sep: string, word: string) => sep + word.toLowerCase()
      );
  }

  ngAfterViewInit(){
    this.initCarousel();
    this.calculateLeftTime();
    // this.appService.getAddress(this.property.location.lat, this.property.location.lng).subscribe(data=>{
    //   console.log(data['results'][0]['formatted_address']);
    //   this.address = data['results'][0]['formatted_address'];
    // })
  }

  ngOnChanges(changes: {[propKey: string]: SimpleChange}){
    if(changes.viewColChanged){
      this.getColumnCount(changes.viewColChanged.currentValue);
      if(!changes.viewColChanged.isFirstChange()){
        this.directiveRef?.update();
      }
    }

    for (let propName in changes) {
      // let changedProp = changes[propName];
      // if (!changedProp.isFirstChange()) {
      //   if(this.property.gallery.length > 1){
      //     this.initCarousel();
      //     this.config.autoHeight = true;
      //     this.directiveRef.update();
      //   }
      // }
    }
  }

  public getColumnCount(value){

    if(value == 25){
      this.column = 4;
      this.title = this.property.title;
    }
    else if(value == 33.3){  // grid 3 columnas
      this.column = 3;
      this.title = this.property.title.length >= 55 ? this.property.title.substring(0,54) + '...': this.property.title;
    }
    else if(value == 50){// cuadricula 2 columnas
      this.column = 2
      this.title = this.property.title.length >= 71 ? this.property.title.substring(0,70) + '...': this.property.title;
    }
    else{
      this.column = 1;  // apaisado
      this.title = this.property.title.length >= 71 ? this.property.title.substring(0,70) + '...': this.property.title;
    }


  }

  /** Labels comerciales Valtum (DB sigue con nombres legacy). */
  public displayTypeLabel(type: string): string {
    switch (type) {
      case 'Venta Directa':
        return 'Reos Okupados';
      case 'Cesión de Crédito':
        return "NPL's";
      case 'Cesión de Remate':
        return 'Cesión de Remate';
      case 'Subasta':
        return 'Subasta';
      default:
        return type || '';
    }
  }

  public getStatusBgColor(status){
    switch (status) {
      case 'Subasta':
        return 'var(--brand-accent, #b0946a)';
      case 'Cesión de Remate':
        return '#457B9D';
      case 'Venta Directa':
      case 'Reos Okupados':
        return '#3E606F';
      case 'Cesión de Crédito':
      case "NPL's":
      case 'NPL':
        return '#1d2532';
      case 'Próximamente':
        return '#CCCCCC';
      case 'OFERTA':
      case 'Finalizada':
        return '#CA2828';
      case 'discount':
        return 'var(--brand-accent, #b0946a)';
      default:
        return '#457B9D';

    }
  }

  public getStatusColor(status){

    switch (status) {
      case 'Subasta' :
        return '#1d2532';
      case 'Cesión de Remate':
      case 'Venta Directa':
      case 'Reos Okupados':
      case 'Cesión de Crédito':
      case "NPL's":
      case 'NPL':
      case 'OFERTA':
      case 'No vendida':
      case 'Finalizada':
      case 'En curso':
      case 'discount':
        return '#FFFF';
      case 'Próximamente':
        return '#4E4E4E';
      default:
        return '#FFFF';
    }
  }


  public initCarousel(){
    this.config = {
      slidesPerView: 1,
      spaceBetween: 0,
      keyboard: false,
      navigation: true,
      pagination: this.pagination,
      grabCursor: true,
      loop: true,
      preloadImages: false,
      lazy: true,
      nested: true,
      // autoplay: {
      //   delay: 5000,
      //   disableOnInteraction: false
      // },
      speed: 500,
      effect: "slide"
    }
  }


  public addToCompare(){
    this.appService.addToCompare(this.property, CompareOverviewComponent, (this.settings.rtl) ? 'rtl':'ltr');
  }

  public onCompare(){
    return this.appService.Data.compareList.filter(item=>item.id == this.property.id)[0];
  }

  public addToFavorites(){
    this.property.favorite = this.appService.addToFavorites(this.property, (this.settings.rtl) ? 'rtl':'ltr');
  }

  public onFavorites(){
    return this.appService.Data.favorites.filter(item=>item.id == this.property.id)[0];
  }

  public isFavorite(): boolean {
    return this.appService.Data.favorites.some(item => item.id === this.property.id);
  }

  public calculateLeftTime(): void {
    const propertyCard: any = document.querySelector(`.left-time-${this.property.guid}`);
    const timeToEnd: any = new Date(this.property.end_date);

    const interval = setInterval(() => {
      try {
        const now = new Date();
        const leftTime = moment.duration(moment(timeToEnd).diff(moment(now)));

        const days = Math.floor(leftTime.asDays());
        const hours = leftTime.hours().toString().padStart(2, '0');
        const minutes = leftTime.minutes().toString().padStart(2, '0');
        const seconds = leftTime.seconds().toString().padStart(2, '0');

        if (leftTime.asMilliseconds() <= 0) {
          clearInterval(interval);
          propertyCard.textContent = "00D 00:00:00";
        } else {
          propertyCard.textContent = `${days}D ${hours}:${minutes}:${seconds}`;
        }
      } catch (e) {
        console.log(e);
        clearInterval(interval);
      }
    }, 1000);
  }

  shareList:any;

  copyUrl(url)
  {
    navigator.clipboard.writeText(url)
    .then(() => {
      this.snackBar.openFromComponent(SnackbarComponent, {
        duration: 3000,
        verticalPosition: 'top',
        panelClass: ['success'],
        data: { message: 'URL copiada al portapapeles' }
      });
    })
    .catch(err => {
      console.error('Error al copiar al portapapeles:', err)
    })
  }

  toggleShare(id)
  {
    if (this.shareList && this.shareList == id) {
      this.shareList = null;
    }else{
      this.shareList = id;
    }
  }
}
