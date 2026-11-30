import { Component, Inject, OnInit } from '@angular/core';
import { UntypedFormBuilder, UntypedFormGroup, Validators } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AcademyService } from 'src/app/api/academy.service';
import { UserService } from 'src/app/api/user.service';
import { brand } from 'src/app/core/brand/brand';
import { GoogleAuthService } from 'src/app/services/google-auth.service';
import { emailValidator, matchingPasswords } from 'src/app/theme/utils/app-validators';

export type AuthModalMode = 'login' | 'register';

export interface AuthModalData {
  mode?: AuthModalMode;
  returnUrl?: string | null;
}

@Component({
  selector: 'app-auth-modal',
  templateUrl: './auth-modal.component.html',
  styleUrls: ['./auth-modal.component.scss']
})
export class AuthModalComponent implements OnInit {
  readonly brand = brand;

  mode: AuthModalMode = 'login';
  returnUrl: string | null = null;
  hide = true;
  hideConfirm = true;
  loading = false;
  googleEnabled = false;
  googleLoading = false;
  done = false;
  doneTitle = '';
  doneText = '';
  formError = '';

  loginForm!: UntypedFormGroup;
  registerForm!: UntypedFormGroup;

  constructor(
    private fb: UntypedFormBuilder,
    private dialogRef: MatDialogRef<AuthModalComponent>,
    @Inject(MAT_DIALOG_DATA) public data: AuthModalData,
    private userService: UserService,
    private academyService: AcademyService,
    private googleAuth: GoogleAuthService,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.mode = this.data?.mode === 'register' ? 'register' : 'login';
    this.returnUrl = this.data?.returnUrl || null;
    this.googleEnabled = this.googleAuth.enabled;

    this.loginForm = this.fb.group({
      email: ['', Validators.compose([Validators.required, Validators.email])],
      password: ['', Validators.compose([Validators.required, Validators.minLength(6)])],
      rememberMe: false
    });

    this.registerForm = this.fb.group({
      email: ['', Validators.compose([Validators.required, emailValidator])],
      password: ['', Validators.compose([Validators.required, Validators.minLength(6)])],
      password_confirmation: ['', Validators.required],
      acceptConditions: [false, Validators.requiredTrue],
      receiveNewsletter: false
    }, { validator: matchingPasswords('password', 'password_confirmation') });
  }

  get isRegister(): boolean {
    return this.mode === 'register';
  }

  get title(): string {
    return this.isRegister ? 'Crear cuenta' : 'Acceder';
  }

  get subtitle(): string {
    return this.isRegister
      ? 'Guarde favoritos, siga sus cursos y reciba alertas de nuevas oportunidades.'
      : 'Inicie sesión para guardar favoritos, seguir sus cursos y recibir alertas.';
  }

  get cta(): string {
    if (this.loading) {
      return this.isRegister ? 'Creando cuenta…' : 'Accediendo…';
    }
    return this.isRegister ? 'Crear cuenta' : 'Acceder';
  }

  get switchText(): string {
    return this.isRegister ? '¿Ya tiene cuenta?' : '¿No tiene cuenta?';
  }

  get switchCta(): string {
    return this.isRegister ? 'Acceder' : 'Crear cuenta';
  }

  switchMode(): void {
    this.formError = '';
    this.mode = this.isRegister ? 'login' : 'register';
  }

  close(): void {
    this.dialogRef.close(this.done ? { authenticated: true } : null);
  }

  submit(): void {
    this.formError = '';
    if (this.isRegister) {
      this.submitRegister();
    } else {
      this.submitLogin();
    }
  }

  onGoogleClick(): void {
    if (this.googleLoading || !this.googleEnabled) {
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
            this.finishSuccess(
              'Sesión iniciada con Google',
              'Ya puede guardar favoritos, seguir sus cursos y recibir alertas de nuevas oportunidades.'
            );
          },
          error: (e) => {
            this.googleLoading = false;
            this.formError = e?.status === 503
              ? 'Google Sign-In aún no está configurado'
              : 'No se pudo iniciar sesión con Google';
          }
        });
      },
      () => {
        this.googleLoading = false;
      }
    );
  }

  continueAfterSuccess(): void {
    const url = this.returnUrl;
    this.dialogRef.close({ authenticated: true });
    if (url) {
      this.router.navigateByUrl(url);
    }
  }

  private submitLogin(): void {
    if (!this.loginForm.valid) {
      this.loginForm.markAllAsTouched();
      return;
    }
    this.loading = true;
    this.userService.login(this.loginForm.value).subscribe({
      next: ({ response }) => {
        this.userService.setAuthToken(response.token);
        this.linkWithAcademy(response.token);
        this.loading = false;
        this.finishSuccess(
          'Sesión iniciada',
          'Ya puede guardar favoritos, seguir sus cursos y recibir alertas de nuevas oportunidades.'
        );
      },
      error: (e) => {
        this.loading = false;
        this.formError = e?.status === 401 ? 'Error de credenciales' : 'Ha ocurrido un error';
      }
    });
  }

  private submitRegister(): void {
    if (!this.registerForm.valid) {
      this.registerForm.markAllAsTouched();
      if (!this.registerForm.value.acceptConditions) {
        this.formError = 'Debe aceptar la Política de privacidad';
      }
      return;
    }
    const user = this.registerForm.value;
    this.loading = true;
    this.userService.userRegister(user).subscribe({
      next: () => {
        this.userService.login({
          email: user.email,
          password: user.password
        }).subscribe({
          next: ({ response }) => {
            this.userService.setAuthToken(response.token);
            this.linkWithAcademy(response.token);
            this.loading = false;
            this.finishSuccess(
              'Cuenta creada',
              'Ya puede guardar favoritos, seguir sus cursos y recibir alertas de nuevas oportunidades.'
            );
          },
          error: () => {
            this.loading = false;
            this.mode = 'login';
            this.formError = 'Cuenta creada. Acceda con su email y contraseña.';
          }
        });
      },
      error: (e) => {
        this.loading = false;
        this.formError = e?.error?.messages
          ? (typeof e.error.messages === 'string' ? e.error.messages : 'No se pudo completar el registro')
          : 'No se pudo completar el registro';
      }
    });
  }

  private finishSuccess(title: string, text: string): void {
    this.done = true;
    this.doneTitle = title;
    this.doneText = text;
  }

  private linkWithAcademy(oportunaliaToken: string): void {
    this.academyService.checkOportunaliaUser(oportunaliaToken).subscribe({
      next: (response: any) => {
        if (response.code !== 200 || !response.response) {
          return;
        }
        if (response.response.already_registered && response.response.token) {
          localStorage.setItem('academy_token', response.response.token);
          if (response.response.student) {
            localStorage.setItem('academy_student', JSON.stringify(response.response.student));
          }
          return;
        }
        this.academyService.autoRegister(oportunaliaToken).subscribe({
          next: (res: any) => {
            if (res?.response?.token) {
              localStorage.setItem('academy_token', res.response.token);
              if (res.response.student) {
                localStorage.setItem('academy_student', JSON.stringify(res.response.student));
              }
            }
          },
          error: () => {}
        });
      },
      error: () => {}
    });
  }
}
