import { brand } from 'src/app/core/brand/brand';
import { Component,OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { UntypedFormBuilder, UntypedFormGroup, Validators } from '@angular/forms';
import { MatSnackBar } from '@angular/material/snack-bar';
import { UserService } from 'src/app/api/user.service';

import { SnackbarComponent } from '../../../custom/snackbar/snackbar.component';

@Component({
  selector: 'app-notifications',
  templateUrl: './notifications.component.html',
  styleUrl: './notifications.component.scss'
})
export class NotificationsComponent implements OnInit{
  readonly brand = brand;


  public notificationForm:UntypedFormGroup;

  constructor(
    public fb: UntypedFormBuilder,
    public snackBar: MatSnackBar, public userService: UserService){}

  ngOnInit() {
    this.notificationForm = this.fb.group({
      notification_auctions: [false],
      notification_favorites: [false],
      notification_news: [false],
    });

    this.userService.getUserData().subscribe(({ response }) => {
      this.notificationForm.patchValue({
        notification_auctions: this.toBoolean(response.notification_auctions),
        notification_favorites: this.toBoolean(response.notification_favorites),
        notification_news: this.toBoolean(response.notification_news),
      });
    });
  }

  private toBoolean(value: unknown): boolean {
    return value === true || value === 1 || value === '1';
  }

  public onNotificationFormSubmit(values: Object):void {
    if (this.notificationForm.valid) {
      const payload = {
        notification_auctions: this.toBoolean(values['notification_auctions']),
        notification_favorites: this.toBoolean(values['notification_favorites']),
        notification_news: this.toBoolean(values['notification_news']),
      };

      this.userService.updateUserNotifications(payload).subscribe((response) => {

        console.log(response);
        this.snackBar.openFromComponent(SnackbarComponent, {
          duration: 3000,
          verticalPosition: 'top',
          panelClass: ['success'],
          data: { message: 'Tu información se ha almacenado correctamente!' }
        });
        // this.snackBar.open('Tu información se ha almacenado correctamente!', '×', { panelClass: 'success', verticalPosition: 'top', duration: 3000 });
      });
    }
  }

  registerNotification(){
    console.log("Clic save and continue Notification");
  }
}
