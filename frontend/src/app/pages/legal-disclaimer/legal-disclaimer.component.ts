import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';





@Component({
  selector: 'app-legal-disclaimer',
  /* standalone: true,
  imports: [CommonModule], */
  templateUrl: './legal-disclaimer.component.html',
  styleUrl: './legal-disclaimer.component.scss'
})
export class LegalDisclaimerComponent implements OnInit{
  readonly brand = brand;

  constructor() { }

  ngOnInit() {
  }

}
