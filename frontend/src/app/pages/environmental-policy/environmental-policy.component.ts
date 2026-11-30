import { brand } from 'src/app/core/brand/brand';
import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'app-environmental-policy',
  /*standalone: true,
  imports: [CommonModule],*/
  templateUrl: './environmental-policy.component.html',
  styleUrl: './environmental-policy.component.scss'
})
export class EnvironmentalPolicyComponent {
  readonly brand = brand;

}
