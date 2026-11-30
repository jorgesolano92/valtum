import { brand } from 'src/app/core/brand/brand';
import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'app-quality-policy',
  /*standalone: true,
  imports: [CommonModule],*/
  templateUrl: './quality-policy.component.html',
  styleUrl: './quality-policy.component.scss'
})
export class QualityPolicyComponent {
  readonly brand = brand;

}
