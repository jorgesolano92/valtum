import { brand } from 'src/app/core/brand/brand';
import { Component, OnInit } from '@angular/core';
import { UntypedFormBuilder, Validators, FormGroup, FormControl } from '@angular/forms';
import { Router } from '@angular/router';
import { MatSnackBar } from '@angular/material/snack-bar';
import { matchingPasswords, emailValidator } from 'src/app/theme/utils/app-validators';
import { AppService } from 'src/app/app.service';
import { UserService } from 'src/app/api/user.service';
import { GoogleAuthService } from 'src/app/services/google-auth.service';

@Component({
  selector: 'app-register',
  templateUrl: './register.component.html',
  styleUrls: ['./register.component.scss']
})
export class RegisterComponent implements OnInit {
  readonly brand = brand;

  public registerForm = new FormGroup({
    email: new FormControl(''),
    password: new FormControl(''),
    password_confirmation: new FormControl(''),
  });
  public hide = true;
  public loading = false;
  public googleEnabled = false;
  public googleLoading = false;

  constructor(
    public fb: UntypedFormBuilder,
    public router: Router,
    public snackBar: MatSnackBar,
    public appService: AppService,
    public userService: UserService,
    private googleAuth: GoogleAuthService
  ) { }

  ngOnInit() {
    this.googleEnabled = this.googleAuth.enabled;
    this.registerForm = this.fb.group({
      email: ['', Validators.compose([Validators.required, emailValidator])],
      password: ['', Validators.compose([Validators.required, Validators.minLength(6)])],
      password_confirmation: ['', Validators.required],
      receiveNewsletter: false,
      acceptConditions: [false, Validators.requiredTrue]
    }, { validator: matchingPasswords('password', 'password_confirmation') });
  }

  public onRegisterFormSubmit(user: any): void {
    if (!user['acceptConditions']) {
      this.snackBar.open('Debes aceptar las condiciones para proceder', '×', {
        panelClass: 'success',
        verticalPosition: 'top',
        duration: 3000
      });
      return;
    }

    if (!this.registerForm.valid) {
      return;
    }

    this.loading = true;
    this.userService.userRegister(user).subscribe({
      next: () => {
        this.userService.login({
          email: user.email,
          password: user.password
        }).subscribe({
          next: ({ response }) => {
            this.userService.setAuthToken(response.token);
            this.loading = false;
            this.snackBar.open('Cuenta creada correctamente', '×', {
              panelClass: 'success',
              verticalPosition: 'top',
              duration: 3000
            });
            this.router.navigate(['/account/profile']);
          },
          error: () => {
            this.loading = false;
            this.router.navigate(['/login']);
          }
        });
      },
      error: (e) => {
        this.loading = false;
        const msg = e?.error?.messages
          ? JSON.stringify(e.error.messages)
          : 'No se pudo completar el registro';
        this.appService.openAlertDialog(msg);
      }
    });
  }

  public onGoogleClick(): void {
    if (this.googleLoading) {
      return;
    }
    this.googleLoading = true;
    this.googleAuth.requestAuthCode().then(
      (code) => {
        this.userService.loginGoogle({ code }).subscribe({
          next: ({ response }) => {
            this.userService.setAuthToken(response.token);
            this.googleLoading = false;
            this.router.navigate(['/account/profile']);
          },
          error: (e) => {
            this.googleLoading = false;
            this.appService.openAlertDialog(
              e?.status === 503
                ? 'Google Sign-In aún no está configurado'
                : 'No se pudo iniciar sesión con Google'
            );
          }
        });
      },
      () => {
        this.googleLoading = false;
      }
    );
  }
}
