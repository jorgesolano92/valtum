import { brand } from 'src/app/core/brand/brand';
import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { MatDialogRef } from '@angular/material/dialog';


@Component({
  selector: 'app-bid-alert',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './bid-alert.component.html',
  styleUrl: './bid-alert.component.scss'
})
export class BidAlertComponent {
  readonly brand = brand;
  constructor(public dialogRef: MatDialogRef<BidAlertComponent>) {}
}
