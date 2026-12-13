<!DOCTYPE html>
<html lang="es" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="x-apple-disable-message-reformatting">
  <title>@yield('title', config('brand.name'))</title>
  <!--[if mso]>
  <noscript>
    <xml>
      <o:OfficeDocumentSettings>
        <o:PixelsPerInch>96</o:PixelsPerInch>
      </o:OfficeDocumentSettings>
    </xml>
  </noscript>
  <![endif]-->
  <style type="text/css">
    body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
    table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
    img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
    body { height: 100% !important; margin: 0 !important; padding: 0 !important; width: 100% !important; }
    a[x-apple-data-detectors] { color: inherit !important; text-decoration: none !important; font-size: inherit !important; font-family: inherit !important; font-weight: inherit !important; line-height: inherit !important; }
    @media only screen and (max-width: 620px) {
      .mobile-full { width: 100% !important; }
      .mobile-padding { padding-left: 20px !important; padding-right: 20px !important; }
      .mobile-stack { display: block !important; width: 100% !important; }
      .mobile-center { text-align: center !important; }
      .mobile-img { width: 100% !important; height: auto !important; }
      .card-stack { display: block !important; width: 100% !important; padding-left: 0 !important; padding-right: 0 !important; }
    }
  </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f4;">
  <!-- Preheader Text -->
  <div style="display: none; max-height: 0; overflow: hidden;">
    @yield('preheader', '')
  </div>

  <!-- Main Container -->
  <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f4f4f4;">
    <tr>
      <td align="center" style="padding: 20px 10px;">

        <!-- Email Content Container -->
        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="900" class="mobile-full" style="max-width: 900px; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">

          <!-- Header -->
          <tr>
            <td align="center" style="padding: 0;" class="mobile-padding">
              <a href="{{ url('/') }}" style="text-decoration: none; display: block;">
                <img src="{{ brand_asset('email_header') ?: url('/email_assets/header.jpg') }}" alt="{{ config('brand.name') }}" width="900" style="display: block; width: 100%; max-width: 900px; height: auto; border: 0; outline: none; text-decoration: none;" class="mobile-full mobile-img" />
              </a>
            </td>
          </tr>

          <tr>
          <td style="padding: 16px">
            
          <!-- Content Section -->
          @yield('content')
          </td>
          </tr>

          <!-- Secondary CTA -->
          <tr>
            <td align="center" style="padding: 40px;" class="mobile-padding">
              <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 24px; color: #666666; text-align: center;">
                ¿Tienes dudas? <a href="{{ $contact_url ?? url('/contacto') }}" target="_blank" style="color: #182061; text-decoration: underline;">Contacta con nosotros</a>
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td align="center" style="padding: 0;" class="mobile-padding">
              <a href="{{ brand_url('propiedades') }}" target="_blank" style="text-decoration: none; display: block;">
                <img src="{{ brand_asset('email_footer') ?: url('/email_assets/footer.jpg') }}" alt="Footer" width="900" style="display: block; width: 100%; max-width: 900px; height: auto; border: 0; outline: none; text-decoration: none;" class="mobile-full mobile-img" />
              </a>
            </td>
          </tr>

          <!-- Brand Logo -->
          <tr>
            <td align="center" style="padding: 20px 40px 20px 40px;" class="mobile-padding">
              <a href="{{ brand_url('?utm_source=email+mk&utm_campaign=junio&utm_id=0001&utm_content=home') }}" target="_blank" style="text-decoration: none; display: block;">
                <img src="{{ brand_asset('email_logo') ?: url('/email_assets/logo.jpg') }}" alt="{{ config('brand.name') }}" width="200" style="display: block; width: 100%; max-width: 1000px; height: auto; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
              </a>
            </td>
          </tr>

          <!-- Social / web (solo si hay URL de marca; no enlazar perfiles de otra marca) -->
          <tr>
            <td style="padding: 30px 40px 20px 40px; background-color: #ffffff;" class="mobile-padding">
              <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                  @if (config('brand.social.linkedin'))
                  <td width="33.33%" align="center" valign="middle" class="mobile-stack" style="padding: 0 10px;">
                    <a href="{{ $social_linkedin ?? config('brand.social.linkedin') }}" target="_blank" style="text-decoration: none; display: block;">
                      <img src="{{ url('/email_assets/linkedin.jpg') }}" alt="LinkedIn" width="200" style="display: block; width: 100%; max-width: 200px; height: auto; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
                    </a>
                  </td>
                  @endif
                  @if (config('brand.social.instagram'))
                  <td width="33.33%" align="center" valign="middle" class="mobile-stack" style="padding: 0 10px;">
                    <a href="{{ $social_instagram ?? config('brand.social.instagram') }}" target="_blank" style="text-decoration: none; display: block;">
                      <img src="{{ url('/email_assets/instagram.jpg') }}" alt="Instagram" width="200" style="display: block; width: 100%; max-width: 200px; height: auto; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
                    </a>
                  </td>
                  @endif
                  <td width="33.33%" align="center" valign="middle" class="mobile-stack" style="padding: 0 10px;">
                    <a href="{{ $social_web ?? brand_url('/') }}" target="_blank" style="text-decoration: none; display: block;">
                      <img src="{{ url('/email_assets/web.jpg') }}" alt="Web" width="200" style="display: block; width: 100%; max-width: 200px; height: auto; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
                    </a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Disclaimer -->
          <tr>
            <td style="padding: 0px 40px 40px 40px; background-color: #ffffff;" class="mobile-padding">
              <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.5; color: #888888; text-align: center;">
                {{ __('emails.layout.legalLine') }}
              </p>
              <p style="margin: 12px 0 0 0; font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.5; color: #888888; text-align: center; font-style: italic;">
                {{ $legal_text ?? __('emails.layout.disclaimerWelcome') }}
              </p>
              <p style="margin: 15px 0 0 0; font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.5; color: #888888; text-align: center;">
                Si no desea recibir comunicaciones comerciales, puede desactivarlas en su <a href="{{ brand_url('account/notifications') }}">perfil</a>,
                darse de baja <a href="{{ brand_url('user/notifications/unsubscribe/' . ($user->id ?? '')) }}">AQUÍ</a> o ejerciendo su derecho de oposición mediante comunicación a nuestro correo electrónico
                <a href="mailto:{{ brand_email('privacy') }}"><span>{{ brand_email('privacy') }}</span></a>.
              </p>
            </td>
          </tr>

        </table>
        <!-- End Email Content Container -->

      </td>
    </tr>
  </table>
  <!-- End Main Container -->

</body>
</html>
