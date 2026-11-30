import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-privacy-policy',
/*   standalone: true,
  imports: [CommonModule], */
  templateUrl: './privacy-policy.component.html',
  styleUrl: './privacy-policy.component.scss'
})
export class PrivacyPolicyComponent implements OnInit{
  readonly brand = brand;
  constructor() { }

  ngOnInit() {
  }
}
