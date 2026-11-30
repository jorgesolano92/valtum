import { brand } from 'src/app/core/brand/brand';
import { Component, Input, OnInit } from '@angular/core';
import { faInstagram, faLinkedinIn, faWhatsapp } from '@fortawesome/free-brands-svg-icons';

@Component({
  selector: 'app-social-icons',
  templateUrl: './social-icons.component.html',
  styleUrls: ['./social-icons.component.scss']
})
export class SocialIconsComponent implements OnInit {
  readonly brand = brand;
  readonly faInstagram = faInstagram;
  readonly faLinkedinIn = faLinkedinIn;
  readonly faWhatsapp = faWhatsapp;

  @Input() iconSize: string = '';
  @Input() iconColor: string = '';

  instagramUrl = '#';
  linkedinUrl = '#';
  whatsappUrl = '#';
  sizeClass = '';

  ngOnInit(): void {
    this.sizeClass = this.iconSize ? `size-${this.iconSize}` : '';
    this.instagramUrl = (this.brand.instagram || '').trim() || '#';
    this.linkedinUrl = (this.brand.linkedin || '').trim() || '#';
    this.whatsappUrl = this.resolveWhatsappUrl();
  }

  /** Vacío / sin teléfono → `#` (capado), igual que Instagram y LinkedIn. */
  private resolveWhatsappUrl(): string {
    const configured = String((this.brand as { whatsapp?: string }).whatsapp || '').trim();
    if (configured && configured !== '#') {
      return configured;
    }
    return '#';
  }
}
