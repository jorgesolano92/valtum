import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';

@Component({
  selector: 'app-mission',
  templateUrl: './mission.component.html',
  styleUrls: ['./mission.component.scss']
})
export class MissionComponent implements OnInit {
  readonly brand = brand;

  constructor() { }

  ngOnInit() {
  }

}
