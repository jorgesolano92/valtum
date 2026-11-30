import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';


@Component({
  selector: 'app-cookie-policy',
  templateUrl: './cookie-policy.component.html',
  styleUrl: './cookie-policy.component.scss'
})
export class CookiePolicyComponent implements OnInit{
  readonly brand = brand;
  constructor() { }

  ngOnInit() {
  }
}
