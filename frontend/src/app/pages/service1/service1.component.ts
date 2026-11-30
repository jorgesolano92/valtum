import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-service1',
  templateUrl: './service1.component.html',
  styleUrl: './service1.component.scss'
})
export class Service1Component implements OnInit {
  readonly brand = brand;

  constructor() {}

  ngOnInit() {
    
  }

}
