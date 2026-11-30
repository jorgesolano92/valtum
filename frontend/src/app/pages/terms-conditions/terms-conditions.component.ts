import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-terms-conditions',
  templateUrl: './terms-conditions.component.html',
  styleUrls: ['./terms-conditions.component.scss']
})
export class TermsConditionsComponent implements OnInit {
  readonly brand = brand;

  constructor() { }

  ngOnInit() {
  }

}
