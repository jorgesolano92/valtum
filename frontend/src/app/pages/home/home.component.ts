import { brand } from 'src/app/core/brand/brand';
/* import { Component, OnInit, Input } from '@angular/core'; */
import { AfterViewInit, Component, ElementRef, OnDestroy, OnInit, ViewChild, inject } from '@angular/core';
import { Settings, AppSettings } from '../../app.settings';
import { AppService } from '../../app.service';
import { Property, Pagination, Location } from '../../app.models';
import { filter, map } from 'rxjs/operators';
import { Subscription } from 'rxjs';
import { MediaChange, MediaObserver } from '@ngbracket/ngx-layout';
import { debounceTime, distinctUntilChanged } from 'rxjs/operators';
/* import { FloatLabelType, MatFormFieldAppearance } from '@angular/material/form-field'; */
import { PublicService } from 'src/app/api/public.service';
import { UactionsService } from 'src/app/services/uactions.service';
import { SearchProperties } from './interfaces/search-properties';
import { Router } from '@angular/router';
import { FormControl,FormsModule, ReactiveFormsModule } from '@angular/forms';

import {
  MatDialog,
  MAT_DIALOG_DATA,
  MatDialogTitle,
  MatDialogContent,
} from '@angular/material/dialog';

import { ModalOffersComponent } from '../modal-offers/modal-offers.component';

import { MarkerClustererOptions } from '@angular/google-maps';
import { GoogleMapsLoaderService } from 'src/app/services/google-maps-loader.service';

@Component({
  selector: 'app-home',
  templateUrl: './home.component.html',
  styleUrls: ['./home.component.scss']
})
export class HomeComponent implements OnInit, AfterViewInit, OnDestroy {
  readonly brand = brand;
  //@Input() variant:number = 1;
  @ViewChild('mapHost') mapHost?: ElementRef<HTMLElement>;
  private mapObserver?: IntersectionObserver;
  watcher: Subscription;
  activeMediaQuery = '';
  provinceList: any;
  categoryList: any;

  values = [{ "value": "60000", "show": "60.000 €"},
  { "value": "80000", "show": "80.000 €"},
  { "value": "100000", "show": "100.000 €"},
  { "value": "120000", "show": "120.000 €"},
  { "value": "140000", "show": "140.000 €"},
  { "value": "150000", "show": "150.000 €"},
  { "value": "160000", "show": "160.000 €"},
  { "value": "180000", "show": "180.000 €"},
  { "value": "200000", "show": "200.000 €"},
  { "value": "220000", "show": "220.000 €"},
  { "value": "240000", "show": "240.000 €"},
  { "value": "260000", "show": "260.000 €"},
  { "value": "280000", "show": "280.000 €"},
  { "value": "300000", "show": "300.000 €"},
  { "value": "320000", "show": "320.000 €"},
  { "value": "340000", "show": "340.000 €"},
  { "value": "360000", "show": "360.000 €"},
  { "value": "380000", "show": "380.000 €"},
  { "value": "400000", "show": "400.000 €"},
  { "value": "450000", "show": "450.000 €"},
  { "value": "500000", "show": "500.000 €"},
  { "value": "550000", "show": "550.000 €"},
  { "value": "600000", "show": "600.000 €"},
  { "value": "650000", "show": "650.000 €"},
  { "value": "700000", "show": "700.000 €"},
  { "value": "750000", "show": "750.000 €"},
  { "value": "800000", "show": "800.000 €"},
  { "value": "850000", "show": "850.000 €"},
  { "value": "900000", "show": "900.000 €"},
  { "value": "950000", "show": "950.000 €"},
  { "value": "1000000", "show": "1 millón €"},
  { "value": "1100000", "show": "1,1 millones €"},
  { "value": "1200000", "show": "1,2 millones €"},
  { "value": "1300000", "show": "1,3 millones €"},
  { "value": "1400000", "show": "1,4 millones €"},
  { "value": "1500000", "show": "1,5 millones €"},
  { "value": "1600000", "show": "1,6 millones €"},
  { "value": "1700000", "show": "1,7 millones €"},
  { "value": "1800000", "show": "1,8 millones €"},
  { "value": "1900000", "show": "1,9 millones €"},
  { "value": "2000000", "show": "2 millones €"},
  { "value": "2100000", "show": "2,1 millones €"},
  { "value": "2200000", "show": "2,2 millones €"},
  { "value": "2300000", "show": "2,3 millones €"},
  { "value": "2400000", "show": "2,4 millones €"},
  { "value": "2500000", "show": "2,5 millones €"},
  { "value": "2600000", "show": "2,6 millones €"},
  { "value": "2700000", "show": "2,7 millones €"},
  { "value": "2800000", "show": "2,8 millones €"},
  { "value": "2900000", "show": "2,9 millones €"},
  { "value": "3000000", "show": "3 millones €"}];

  markerClustererOptions: MarkerClustererOptions = {
    imagePath: 'https://developers.google.com/maps/documentation/javascript/examples/markerclusterer/m',
    styles: [
    {
      textColor: 'white',
      url: 'https://developers.google.com/maps/documentation/javascript/examples/markerclusterer/m1.png', // URL de la imagen del cluster
      height: 53, // Altura de la imagen
      width: 53, // Ancho de la imagen
      textSize: 14, // Tamaño del texto dentro del cluster
      anchorText: [19, 0]
    },
    {
      textColor: 'white',
      url: 'https://developers.google.com/maps/documentation/javascript/examples/markerclusterer/m1.png', // URL de la imagen del cluster
      height: 56,
      width: 56,
      textSize: 14,
      anchorText: [19, 0]
    },
    {
      textColor: 'white',
      url: 'https://developers.google.com/maps/documentation/javascript/examples/markerclusterer/m1.png', // URL de la imagen del cluster
      height: 66,
      width: 66,
      textSize: 14,
      anchorText: [19, 0]
    }]
  };
  // 40.4380986, -3.844343
  getLat()
  {var screenWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
    if (screenWidth > 1920) {
      return 40.4380986;
    } else if (screenWidth == 1920) {
      return 40.4380986;
    } else {
      return 40.4380986;
    }
  }
  getLng()
  {var screenWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
    if (screenWidth > 1920) {
      return -3.844343;
    } else if (screenWidth == 1920) {
      return -3.844343;
    } else {
      return -3.844343;
    }
  }

  getZoomLevel() {
    var screenWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
    console.log(screenWidth);
    if (screenWidth > 2048) {
      console.log(7)
      return 7;
    } else if (screenWidth >= 1920) {
      return 6;
    } else {
      return 5;
    }
  }

  getGreedy() {
    var screenWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
    console.log(screenWidth);
    if (screenWidth > 2048) {
      return null;
    } else if (screenWidth >= 1360) {
      return null;
    } else {
      return "greedy";
    }
  }

  markerClustererImagePath =
      'https://developers.google.com/maps/documentation/javascript/examples/markerclusterer/m';

  //center: google.maps.LatLngLiteral = { lat: 40.678178, lng: -73.944158};
  center: google.maps.LatLngLiteral = { lat: this.getLat(), lng: this.getLng() };
  zoom: number = this.getZoomLevel();
  markerOptions: google.maps.MarkerOptions = { draggable: false, icon: { url: 'assets/marker.png', scaledSize: { width: 50, height: 60 } as google.maps.Size } };
  markerPositions: { lat: number, lng: number, title: string, route: string, category: number, province: string}[] = [];
  mapOptions: google.maps.MapOptions = {
    fullscreenControl: true,
    mapTypeControl: true,
    gestureHandling: this.getGreedy()
  }
  showMap = false;
  mapLoading = false;

  options: any[] = [];
  options1: any[] = [];
  selectedValue: string;
  selectedValue1 = new FormControl("");
  isEditable: boolean = false;
  edited:boolean = false;

  onSelectionChange(event: any) {
    this.isEditable = event.value === 'custom'; // Cambia esta condición según tus necesidades
    if (this.isEditable) {
      this.selectedValue1.patchValue("");
    }
  }

  onBlur() {
    if (this.edited) {
      this.options.shift();
    }
    this.isEditable = false;
    this.options.unshift({value:this.selectedValue1.value, show: new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR' }).format(parseFloat(this.selectedValue1.value))});
    this.selectedValue = this.selectedValue1.value;

    this.edited = true;
  }

  selectedValue2: string;
  selectedValue3 = new FormControl("");
  isEditable1: boolean = false;
  edited1:boolean = false;

  onSelectionChange1(event: any) {
    this.isEditable1 = event.value === 'custom'; // Cambia esta condición según tus necesidades
    if (this.isEditable1) {
      this.selectedValue3.patchValue("");
    }
  }

  onBlur1() {
    if (this.edited1) {
      this.options1.shift();
    }
    this.isEditable1 = false;
    this.options1.unshift({value:this.selectedValue3.value, show: new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR' }).format(parseFloat(this.selectedValue3.value))});
    this.selectedValue2 = this.selectedValue3.value;

    this.edited1 = true;
  }


  public searchPropertiesValues: SearchProperties = {
    min: null,
    max: null,
    search: null,
    type: 0,
    category: null
  }
  public slides: any[] = [];
  public properties: Property[];
  public viewType: string = 'grid';
  public viewCol: number = 25;
  public count: number = 8;
  public sort: string;
  public searchFields: any;
  public removedSearchField: string | null;
  public pagination:Pagination = new Pagination(1, 8, null, 2, 0, 0);
  public message: string | null;
  public featuredProperties: any[];
  public soonProperties: any[];
  public locations: Location[];

  public settings: Settings;
  constructor(public appSettings:AppSettings, public appService:AppService, public mediaObserver: MediaObserver, 
    public uActionsService: UactionsService, private publicService: PublicService, public router: Router,
    private googleMapsLoader: GoogleMapsLoaderService) {
    this.settings = this.appSettings.settings;

    this.watcher = mediaObserver.asObservable()
    .pipe(filter((changes: MediaChange[]) => changes.length > 0), map((changes: MediaChange[]) => changes[0]))
    .subscribe((change: MediaChange) => {
      // console.log(change)
      if(change.mqAlias == 'xs') {
        this.viewCol = 100;
      }
      else if(change.mqAlias == 'sm'){
        this.viewCol = 50;
      }
      else if(change.mqAlias == 'md'){
        this.viewCol = 33.3;
      }
      else{
        this.viewCol = 25;
      }
    });

  }
  
  dialog = inject(MatDialog);

  openDialog() {
    if (!localStorage.getItem('popupofertas') /*&& !localStorage.getItem('token')*/) {
      localStorage.setItem('popupofertas','1');
      this.dialog.open(ModalOffersComponent, {
        maxWidth: '95vw'
      });
    }
  }

  ngOnInit() {
    this.getSlides();
    // this.getLocations();
    this.getProperties();
    this.getFeaturedProperties();
    this.getSoonProperties();
    this.getProvinceList();
    this.getCategoryList();
    // Modal academia desactivado temporalmente — descomentar para volver a mostrarlo al entrar
    // this.openDialog();

    for (let i = 0; i < this.values.length; i++)
    {
      this.options.push(this.values[i]);
      this.options1.push(this.values[i]);
    }
    this.options.push({value: 'custom', show: 'Personalizado'});
    this.options1.push({value: 'custom', show: 'Personalizado'});
  }

  ngDoCheck(){
    if(this.settings.loadMore.load){
      this.settings.loadMore.load = false;
      this.getProperties();
    }
  }

  ngAfterViewInit() {
    this.observeMapHost();
  }

  ngOnDestroy(){
    this.mapObserver?.disconnect();
    this.resetLoadMore();
    this.watcher.unsubscribe();
  }

  private observeMapHost(): void {
    if (!this.mapHost?.nativeElement || typeof IntersectionObserver === 'undefined') {
      return;
    }
    this.mapObserver?.disconnect();
    this.mapObserver = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        this.mapObserver?.disconnect();
        this.enableMap();
      }
    }, { root: null, rootMargin: '200px 0px', threshold: 0.01 });
    this.mapObserver.observe(this.mapHost.nativeElement);
  }

  public getSlides(){
    this.appService.getHomeCarouselSlides().subscribe(res=>{
      this.slides = res;
    })
  }

  public getLocations(){
    this.appService.getLocations().subscribe(res =>{
      this.locations = res;
    })
  }

  public getProperties(){
    //console.log('get properties by : ', this.searchFields);
    this.appService.getProperties().subscribe(info => {
      // const data = info?.response && info?.code === 200 ? info.response : [];

      for(let properties of info) {
        for(let i of properties.response)
        {
          if (i.lat && i.lng) {
            this.markerPositions.push({lat:parseFloat(i.lat),lng:parseFloat(i.lng),title:i.title,route:'/inversiones/'+i.link_rewrite,category:i.active_category_id, province:i.province});
          }
        }
      }

      /*if(this.properties && this.properties.length > 0){
        this.settings.loadMore.page++;
        this.pagination.page = this.settings.loadMore.page;
      }
      let result = this.filterData(data);
      if(result.data?.length == 0) {        
        this.properties = [];
        this.pagination = new Pagination(1, this.count, null, 2, 0, 0);
        this.message = 'No hay resultados';
        return false;
      }
      if(this.properties && this.properties.length > 0){
        this.properties = this.properties.concat(result.data);
      }
      else{
        this.properties = result.data;
      }
      this.pagination = result.pagination;
      this.message = null;

      if(this.properties.length == this.pagination.total){
        this.settings.loadMore.complete = true;
        this.settings.loadMore.result = this.properties.length;
      }
      else{
        this.settings.loadMore.complete = false;
      }

      if(this.settings.header == 'map'){
        this.locations.length = 0;
        this.properties.forEach(p => {
          let loc = new Location(p.id, p.location.lat, p.location.lng);
          this.locations.push(loc);
        });
        this.locations = [...this.locations];
      }*/
      return true;
    })
  }

  public resetLoadMore(){
    this.settings.loadMore.complete = false;
    this.settings.loadMore.start = false;
    this.settings.loadMore.page = 1;
    this.pagination = new Pagination(1, this.count, null, null, this.pagination.total, this.pagination.totalPages);
  }

  public filterData(data){
    return this.appService.filterData(data, this.searchFields, this.sort, this.pagination.page, this.pagination.perPage);
  }

  public searchClicked(){
    this.properties.length = 0;
    this.getProperties();
  }
  public searchChanged(event){
    event.valueChanges.subscribe(() => {
      this.resetLoadMore();
      this.searchFields = event.value;
      setTimeout(() => {
        this.removedSearchField = null;
      });
      if(!this.settings.searchOnBtnClick){
        this.properties.length = 0;
      }
    });
    event.valueChanges.pipe(debounceTime(500), distinctUntilChanged()).subscribe(() => {
      if(!this.settings.searchOnBtnClick){
        this.getProperties();
      }
    });
  }
  public removeSearchField(field){
    this.message = null;
    this.removedSearchField = field;
  }

  public searchProperties() {    
    console.log(this.searchPropertiesValues);
    this.uActionsService.buildURL(this.searchPropertiesValues);
    this.router.navigateByUrl('/inversiones?search=true');
  }

  public changeCount(count){
    this.count = count;
    this.resetLoadMore();
    this.properties.length = 0;
    this.getProperties();

  }
  public changeSorting(sort){
    this.sort = sort;
    this.resetLoadMore();
    this.properties.length = 0;
    this.getProperties();
  }
  public changeViewType(obj){
    this.viewType = obj.viewType;
    this.viewCol = obj.viewCol;
  }


  public getFeaturedProperties(){
    this.appService.getFeaturedProperties().subscribe(properties=>{
      this.featuredProperties = properties.response;
    })
  }

  public getSoonProperties(){
    this.appService.getSoonProperties().subscribe(properties=>{
      this.soonProperties = properties.response;
      console.log(this.soonProperties);
    })
  }

/*     public getAppearance(): MatFormFieldAppearance {
      return (this.variant != 3) ? 'outline' : 'fill';
   }
   public getFloatLabel(): FloatLabelType {
      return (this.variant == 1) ? 'always' : 'auto';
   } */

  getProvinceList(){
    this.publicService.provinceList(1)
      .subscribe(
        (response) => {
          this.provinceList = response.response;
        },
        (error) => {

        }
      )
  }

  getCategoryList(){
    this.publicService.categoryList()
      .subscribe(
        (response) => {
          this.categoryList = response.response;
        },
        (error) => {

        }
      )
  }

  setSearchProps(value: any, key: string) {
  console.log(value,key);
  this.searchPropertiesValues[key] = isNaN(parseInt(value)) ? value : parseInt(value);
  }

  // ---------- Rediseño Valtum: hero, tabs, buscador, asesor y FAQ ----------

  /** Pestañas de categoría (type = auction_type_id; 0 = todos). */
  readonly homeTabs: { key: string; label: string; type: number }[] = [
    { key: 'todos',   label: 'Todos',                type: 0 },
    { key: 'subasta', label: 'Subastas concursales', type: 1 },
    { key: 'cesion',  label: 'Cesión de remate',     type: 3 },
    { key: 'reo',     label: 'REOs ocupados',        type: 2 },
    { key: 'npl',     label: "NPL's",                type: 4 }
  ];
  activeTab = this.homeTabs[0];

  readonly steps = [
    { n: 'PASO 1', title: 'Análisis del activo',     text: 'Nota simple, cargas, situación posesoria y valoración.' },
    { n: 'PASO 2', title: 'Estrategia y puja',       text: 'Definimos precio máximo y gestionamos la participación.' },
    { n: 'PASO 3', title: 'Adjudicación y posesión', text: 'Decreto, inscripción registral y toma de posesión.' }
  ];

  readonly faqs = [
    { q: '¿Qué necesito para registrarme?',
      a: 'Solo tu DNI y un teléfono, o entrar con Google. El resto de datos te los pedimos únicamente cuando vayas a cerrar una operación.' },
    { q: '¿Qué información tengo de cada activo?',
      a: 'Ficha completa con cargas, situación posesoria y documentación, y el estado de la operación actualizado en tiempo real.' },
    { q: '¿Qué es una cesión de remate?',
      a: 'Adquieres la posición de quien ganó una subasta judicial antes de que se firme la adjudicación, sin tener que pujar.' },
    { q: '¿Cuánto cuesta el acompañamiento jurídico?',
      a: 'Cada servicio tiene su tarifa publicada en la página de Servicios. Antes de empezar sabes exactamente lo que vas a pagar.' }
  ];

  advisorSent = false;
  advisorError = '';

  /** Oportunidades destacadas filtradas por la pestaña activa. */
  get filteredFeatured(): any[] {
    const list = this.featuredProperties || [];
    if (!this.activeTab.type) {
      return list;
    }
    return list.filter(p => Number(p?.auction_type_id) === this.activeTab.type);
  }

  selectTab(tab: { key: string; label: string; type: number }): void {
    this.activeTab = tab;
    this.searchPropertiesValues.type = tab.type;
  }

  onHomeCategoryChange(value: string): void {
    const id = parseInt(value, 10);
    this.searchPropertiesValues.category = id
      ? (this.categoryList || []).find((c: any) => c.id === id) ?? null
      : null;
  }

  onHomeSearch(event: Event, ubicacion: string, min: string, max: string): void {
    event.preventDefault();
    const loc = (ubicacion || '').trim();
    this.searchPropertiesValues.type = this.activeTab.type;
    this.searchPropertiesValues.search = loc ? { name: loc } : null;
    this.searchPropertiesValues.min = min ? parseInt(min, 10) : null;
    this.searchPropertiesValues.max = max ? parseInt(max, 10) : null;
    this.searchProperties();
  }

  onAdvisorSubmit(event: Event, nombre: string, telefono: string): void {
    event.preventDefault();
    if (!nombre?.trim()) {
      this.advisorError = 'Indique su nombre.';
      return;
    }
    if (!/^[+\d][\d\s-]{7,}$/.test((telefono || '').trim())) {
      this.advisorError = 'Indique un teléfono válido.';
      return;
    }
    this.advisorError = '';
    // TODO: conectar con el endpoint de contacto (PublicService.sendContactData) cuando admita solicitud de llamada.
    console.log('Solicitud de llamada', { nombre: nombre.trim(), telefono: telefono.trim() });
    this.advisorSent = true;
  }

  scrollToAdvisor(): void {
    document.getElementById('asesor')?.scrollIntoView({ behavior: 'smooth' });
  }

  trackByProperty(_: number, p: any): any {
    return p?.id ?? p?.guid ?? _;
  }

  navigateTo(route: string): void {
    window.location.href = route;
  }

  async enableMap(): Promise<void> {
    if (this.showMap || this.mapLoading) {
      return;
    }
    this.mapLoading = true;
    try {
      await this.googleMapsLoader.load();
      this.markerOptions = {
        draggable: false,
        icon: { url: 'assets/marker.png', scaledSize: new google.maps.Size(50, 60) }
      };
      this.showMap = true;
    } catch (error) {
      console.error('Error cargando Google Maps:', error);
    } finally {
      this.mapLoading = false;
    }
  }

  province_map:any;
  category_map:any;

  markersAux = [];

  filterMapMarkers()
  {
    if (!this.markersAux.length) {
      this.markersAux = this.markerPositions;
    }
    
    this.markerPositions = this.markersAux;

    console.log(this.markersAux,this.province_map, this.category_map);

    if (this.province_map && this.province_map != '' && this.province_map != 0) {
      console.log('aqui 1')
      this.markerPositions = this.markersAux.filter(x=>x.province == this.province_map);
    }

    if (this.category_map && this.category_map != '' && this.category_map != 0) {
      console.log('aqui 2')
      this.markerPositions = this.markersAux.filter(x=>x.category == this.category_map);
    }

    console.log(this.markerPositions);

  }

}
