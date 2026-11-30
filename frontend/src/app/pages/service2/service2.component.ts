import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-service2',
  templateUrl: './service2.component.html',
  styleUrl: './service2.component.scss'
})
export class Service2Component implements OnInit {
  readonly brand = brand;

  constructor() {}

  ngOnInit() {
    
  }

}
