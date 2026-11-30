import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';
import { UntypedFormBuilder, UntypedFormGroup, Validators } from '@angular/forms';
import { PublicService } from 'src/app/api/public.service';
import { AppService } from 'src/app/app.service';

type ServicePack = {
  num: string;
  name: string;
  sub: string;
};

type PackRow = {
  label: string;
  /** Pack index from which this feature is included (0-based). */
  from: number;
};

@Component({
  selector: 'app-service3',
  templateUrl: './service3.component.html',
  styleUrl: './service3.component.scss'
})
export class Service3Component implements OnInit {
  readonly brand = brand;

  readonly packs: ServicePack[] = [
    { num: 'PACK 1', name: 'Defensa', sub: 'Asistencia legal completa' },
    { num: 'PACK 2', name: 'Posesión', sub: 'Recuperar el inmueble' },
    { num: 'PACK 3', name: 'Custodia', sub: 'Protegerlo y mantenerlo' },
    { num: 'PACK 4', name: 'Llave en mano', sub: 'Listo para vender o alquilar' },
  ];

  readonly packRows: PackRow[] = [
    { label: 'Abogado especialista', from: 0 },
    { label: 'Procurador', from: 0 },
    { label: 'Negociación con el ocupante', from: 0 },
    { label: 'Vaciado del inmueble *', from: 1 },
    { label: 'Cambio de cerradura *', from: 1 },
    { label: 'Limpieza integral', from: 2 },
    { label: 'Instalación de alarma', from: 2 },
    { label: 'Reforma y adecuación', from: 3 },
  ];

  readonly pillars = [
    {
      num: '01',
      title: 'Vía judicial y extrajudicial, coordinadas',
      text: 'El mismo equipo lleva el procedimiento y la negociación con el ocupante. Si hay acuerdo, se acorta el plazo; si no, el expediente ya está en marcha.',
    },
    {
      num: '02',
      title: 'Estado del activo, siempre al día',
      text: 'Le informamos de cada novedad del expediente y de la situación física del inmueble, sin que tenga que preguntar.',
    },
    {
      num: '03',
      title: 'Red técnica en toda España',
      text: 'Un equipo propio de mantenimiento y colaboradores locales nos permiten actuar rápido, esté donde esté el activo.',
    },
  ];

  readonly trust = [
    {
      title: 'Información transparente',
      text: 'Toda la documentación de cada activo, disponible antes de decidir.',
    },
    {
      title: 'Precios ajustados a mercado',
      text: 'Oportunidades por debajo de tasación, con el coste de gestión claro desde el principio.',
    },
    {
      title: 'Acompañamiento jurídico',
      text: 'Nuestro equipo legal le asesora en cada paso de la compra.',
    },
  ];

  selectedPack = 0;
  form: UntypedFormGroup;
  sending = false;
  sent = false;
  error = '';

  constructor(
    private fb: UntypedFormBuilder,
    private publicService: PublicService,
    private appService: AppService
  ) {}

  ngOnInit(): void {
    this.form = this.fb.group({
      firstname: ['', Validators.required],
      phone: ['', Validators.required],
    });
  }

  get packName(): string {
    return this.packs[this.selectedPack]?.name || '';
  }

  selectPack(index: number): void {
    this.selectedPack = index;
  }

  included(from: number, packIndex: number): boolean {
    return from <= packIndex;
  }

  scrollTo(id: string): void {
    const el = document.getElementById(id);
    el?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  submit(): void {
    this.error = '';
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      this.error = 'Indica tu nombre y teléfono.';
      return;
    }
    const v = this.form.getRawValue();
    const phone = String(v.phone || '').trim();
    const phoneKey = phone.replace(/\D+/g, '') || String(Date.now());
    const payload = {
      firstname: String(v.firstname || '').trim(),
      lastname: '-',
      email: `llamada.${phoneKey}@no-reply.valtumactivos.com`,
      phone,
      code: phone,
      subject: `Servicio integral — Pack ${this.packName}`,
      message: `Solicitud de llamada.\nTeléfono: ${phone}\nPack: ${this.packs[this.selectedPack].num} — ${this.packName}`,
    };
    this.sending = true;
    this.publicService.sendContactData(payload).subscribe({
      next: () => {
        this.sending = false;
        this.sent = true;
        this.form.reset();
      },
      error: () => {
        this.sending = false;
        this.error = 'No se pudo enviar. Inténtalo de nuevo.';
        this.appService.openAlertDialog('Error al enviar la solicitud');
      },
    });
  }
}
