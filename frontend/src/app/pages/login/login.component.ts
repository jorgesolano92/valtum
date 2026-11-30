import { Component, OnInit } from '@angular/core';
import { UntypedFormGroup, UntypedFormBuilder, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { UserService } from 'src/app/api/user.service';
import { AppService } from 'src/app/app.service';
import { AcademyService } from 'src/app/api/academy.service';
import { GoogleAuthService } from 'src/app/services/google-auth.service';

@Component({
  selector: 'app-login',
  templateUrl: './login.component.html',
  styleUrls: ['./login.component.scss']
})
export class LoginComponent implements OnInit {
  public loginForm: UntypedFormGroup;
  public hide = true;
  public googleEnabled = false;
  public googleLoading = false;

  constructor(
    public fb: UntypedFormBuilder,
    public router: Router,
    public userService: UserService,
    public appService: AppService,
    public academyService: AcademyService,
    private googleAuth: GoogleAuthService
  ) { }

  ngOnInit() {
    this.googleEnabled = this.googleAuth.enabled;
    this.loginForm = this.fb.group({
      email: [null, Validators.compose([Validators.required, Validators.email])],
      password: [null, Validators.compose([Validators.required, Validators.minLength(6)])],
      rememberMe: false
    });
  }

  public onLoginFormSubmit(values: Object): void {
    if (this.loginForm.valid) {
      this.userService.login(values).subscribe({
        next: ({ response }) => {
          this.userService.setAuthToken(response.token);
          this.linkWithAcademy(response.token);
          this.router.navigate(['/account/profile']);
        },
        error: (e) => this.appService.openAlertDialog(
          e.status === 401 ? 'Error de credenciales' : 'Ha ocurrido un error'
        )
      });
    }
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
            this.linkWithAcademy(response.token);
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

  private linkWithAcademy(oportunaliaToken: string): void {
    this.academyService.checkOportunaliaUser(oportunaliaToken).subscribe({
      next: (response: any) => {
        if (response.code === 200 && response.response) {
          if (response.response.already_registered && response.response.token) {
            localStorage.setItem('academy_token', response.response.token);
            if (response.response.student) {
              localStorage.setItem('academy_student', JSON.stringify(response.response.student));
            }
          }
        }
      },
      error: () => {}
    });
  }
}
