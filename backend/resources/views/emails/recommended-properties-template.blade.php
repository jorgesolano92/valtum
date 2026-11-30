<!DOCTYPE html>
<html lang="es" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="x-apple-disable-message-reformatting">
  <title>{{ $title ?? 'Propiedades que te pueden interesar' }}</title>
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
    body, table, td, p, span, a, h1, h2, h3, strong, small { font-family: Arial, Helvetica, sans-serif !important; }
    table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
    img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
    body { height: 100% !important; margin: 0 !important; padding: 0 !important; width: 100% !important; }
    a[x-apple-data-detectors] { color: inherit !important; text-decoration: none !important; font-size: inherit !important; font-family: Arial, Helvetica, sans-serif !important; font-weight: inherit !important; line-height: inherit !important; }
    @media only screen and (max-width: 620px) {
      .mobile-full { width: 100% !important; }
      .mobile-padding { padding-left: 20px !important; padding-right: 20px !important; }
      .mobile-stack { display: block !important; width: 100% !important; }
      .mobile-stack-2 { display: block !important; width: 49% !important; float: left }
      .mobile-center { text-align: center !important; }
      {{-- .mobile-img { width: 100% !important; height: auto !important; } --}}
      .card-stack { display: block !important; width: 100% !important; padding-left: 0 !important; padding-right: 0 !important; }
    }
  </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f4; font-family: Arial, Helvetica, sans-serif;">
  <!-- Preheader Text -->
  <div style="display: none; max-height: 0; overflow: hidden;">
    {{ $preheader ?? '' }}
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

          <!-- Title Section -->
          <tr>
            <td align="center" style="padding: 30px 40px 10px 40px; background-color: #ffffff;" class="mobile-padding">
              <!-- Main Title -->
              <h1 style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 25px; font-weight: bold; color: #182061; line-height: 1.3;">
                {{ $title ?? 'Propiedades que te pueden interesar' }}
              </h1>

              <!-- Subtitle/Location -->
              @if(isset($city) && isset($province))
              <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 22px; color: #182061;">
                {{ $city }}, {{ $province }}
              </p>
              @endif
            </td>
          </tr>

          <!-- Description -->
          <tr>
            <td style="padding: 20px 40px 30px 40px;" class="mobile-padding">
              <div style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 22px; line-height: 1.6; color: #182061; text-align: center;">
                <strong>Hola {{ $firstname ?? '' }},</strong><br>
                <span style="font-family: Arial, Helvetica, sans-serif; font-size: 22px; color: #182061; font-weight: bold">{!! $description ?? '' !!}</span>
              </div>
            </td>
          </tr>

          <!-- Divider -->
          <tr>
            <td style="padding: 0 40px;" class="mobile-padding">
              <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                  <td style="border-top: 1px solid #e0e0e0;"></td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Properties List -->
          <tr>
            <td style="padding: 30px 40px 10px 40px;" class="mobile-padding">

              @foreach($auctions as $auction)
                @php
                  // Calcular descuento si hay tasación y precio inicial
                  $discountPercent = null;
                  if (isset($auction->appraisal_value) && $auction->appraisal_value > 0 && isset($auction->start_price) && $auction->start_price > 0) {
                    $discountPercent = round((($auction->appraisal_value - $auction->start_price) / $auction->appraisal_value) * 100);
                  }
                  
                  // Obtener datos del activo
                  $city = $auction->city ?? ($auction->active->city ?? '');
                  // Obtener nombre de la provincia (puede ser objeto o string)
                  $province = '';
                  if (isset($auction->province)) {
                    if (is_object($auction->province) && isset($auction->province->name)) {
                      $province = $auction->province->name;
                    } elseif (is_array($auction->province) && isset($auction->province['name'])) {
                      $province = $auction->province['name'];
                    } else {
                      $province = $auction->province;
                    }
                  } elseif (isset($auction->active->province)) {
                    if (is_object($auction->active->province) && isset($auction->active->province->name)) {
                      $province = $auction->active->province->name;
                    } elseif (is_array($auction->active->province) && isset($auction->active->province['name'])) {
                      $province = $auction->active->province['name'];
                    } else {
                      $province = $auction->active->province;
                    }
                  }
                  $area = $auction->active->area ?? '';
                  $activeType = $auction->type ?? '';
                  $reference = $auction->auto ?? '';
                  $appraisalValue = $auction->appraisal_value ?? 0;
                  $minimumBid = $auction->minimum_bid ?? $auction->start_price ?? 0;
                  
                  // Obtener imagen principal
                  $mainImage = $auction->image ?? '';
                  if (isset($auction->active_id)) {
                    $allImages = \App\Http\Resources\ActiveImagesResource::collection(
                      \App\Models\ActiveImages::with('image')
                        ->where("active_images.active_id", "=", $auction->active_id)
                        ->get()
                    )->toArray(null);
                    if (count($allImages) > 0) {
                      $mainImage = $allImages[0]['path'] ?? $mainImage;
                    }
                  }
                  
                  // Obtener tipo de activo
                  $activeTypeText = '';
                  if (isset($auction->auction_type_id)) {
                    switch($auction->auction_type_id) {
                      case 1:
                        $activeTypeText = 'Subasta';
                        break;
                      case 2:
                        $activeTypeText = 'Venta Directa';
                        break;
                      case 3:
                        $activeTypeText = 'Cesión de Remate';
                        break;
                      case 4:
                        $activeTypeText = 'Cesión de Crédito';
                        break;
                      default:
                        $activeTypeText = $activeType ?? '';
                    }
                  }
                @endphp

                <!-- START ITEM -->
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin-bottom: 25px; background-color: #ffffff; border: 1px solid #e9ecef; border-radius: 8px; overflow: hidden;">
                  <!-- Title Section -->
                  <tr>
                    <td style="padding: 15px;" class="mobile-padding">
                      <!-- Title with Discount -->
                      <a href="{{ $auction->path ?? url('/propiedades/' . $auction->link_rewrite) }}" target="_blank" style="text-decoration: none;">
                        <p style="margin: 0 0 5px 0; font-family: Arial, Helvetica, sans-serif; font-size: 24px; font-weight: bold; color: #182061; line-height: 1.3;">
                          {{ $auction->title }}@if($discountPercent && $discountPercent > 0) CON UN <span style="color: #DF5E46;">{{ $discountPercent }}% DE DESCUENTO</span>@endif
                        </p>
                      </a>
                      <!-- City -->
                      @if($city)
                      <p style="margin: 0 0 10px 0; font-family: Arial, Helvetica, sans-serif; font-size: 13px; color: #666666;">
                        {{ $city }}
                      </p>
                      @endif
                      <!-- Price -->
                      <p style="margin: 0 0 15px 0; font-family: Arial, Helvetica, sans-serif; font-size: 18px; font-weight: bold; color: #182061;">
                        {{ $auction->startPrice ?? number_format($auction->start_price ?? 0, 2, ',', '.') }} €
                      </p>
                    </td>
                  </tr>
                  
                  <!-- Images Section (first image double size, 2 others below) -->
                  @php
                    $displayImages = [];
                    if (isset($auction->active_id)) {
                      $allImages = \App\Http\Resources\ActiveImagesResource::collection(
                        \App\Models\ActiveImages::with('image')
                          ->where("active_images.active_id", "=", $auction->active_id)
                          ->get()
                      )->toArray(null);
                      $displayImages = array_slice($allImages, 0, 3);
                    } else {
                      if (!empty($auction->image)) {
                        $displayImages = [['path' => $auction->image]];
                      }
                    }
                  @endphp
                  @if(count($displayImages) > 0)
                  <tr>
                    <td style="padding: 0 220px;" class="mobile-padding">
                      <table role="presentation" cellspacing="5" cellpadding="0" border="0" width="100%">
                        <!-- First row: Main image (double size) -->
                        @if(isset($displayImages[0]))
                        <tr>
                          <td colspan="2" align="center" style="padding: 0 0 5px 0;">
                            <a href="{{ $auction->path ?? url('/propiedades/' . $auction->link_rewrite) }}" target="_blank" style="text-decoration: none; display: block;">
                              <img src="{{ $displayImages[0]['path'] ?? ($auction->image ?? '') }}" alt="{{ $auction->title }}" width="360" style="display: block; width: 360px; max-width: 360; height: 240px; object-fit: cover; border-radius: 20px; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
                            </a>
                          </td>
                        </tr>
                        @endif
                        <!-- Second row: Two smaller images -->
                        @if(count($displayImages) > 1)
                        <tr>
                          <!-- Second image -->
                          @if(isset($displayImages[1]))
                          <td width="50%" align="center" valign="top" class="mobile-stack-2" style="padding: 0 2.5px 0 0;">
                            <a href="{{ $auction->path ?? url('/propiedades/' . $auction->link_rewrite) }}" target="_blank" style="text-decoration: none; display: block;">
                              <img src="{{ $displayImages[1]['path'] ?? '' }}" alt="{{ $auction->title }}" width="177" style="display: block; width: 100%; max-width: 177px; height: 180px; object-fit: cover; border-radius: 20px; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
                            </a>
                          </td>
                          @endif
                          <!-- Third image -->
                          @if(isset($displayImages[2]))
                          <td width="50%" align="center" valign="top" class="mobile-stack-2" style="padding: 0 0 0 2.5px;">
                            <a href="{{ $auction->path ?? url('/propiedades/' . $auction->link_rewrite) }}" target="_blank" style="text-decoration: none; display: block;">
                              <img src="{{ $displayImages[2]['path'] ?? '' }}" alt="{{ $auction->title }}" width="177" style="display: block; width: 100%; max-width: 177px; height: 180px; object-fit: cover; border-radius: 20px; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
                            </a>
                          </td>
                          <td style="clear: both;">
                            
                          </td>
                          @else
                          <!-- If no third image, fill the space -->
                          <td width="50%" style="padding: 0 0 0 2.5px;"></td>
                          @endif
                        </tr>
                        @endif
                      </table>
                    </td>
                  </tr>
                  @endif
                  
                  <!-- Description Section -->
                  @php
                    $description = isset($auction->description) ? $auction->description : '';
                    
                    // Limitar descripción: máximo 2 párrafos o 500 caracteres (lo que ocurra primero)
                    if ($description) {
                      // Primero intentar dividir por párrafos HTML (<p> tags)
                      preg_match_all('/<p[^>]*>.*?<\/p>/is', $description, $paragraphMatches);
                      
                      if (count($paragraphMatches[0]) >= 2) {
                        // Si hay 2 o más párrafos, tomar solo los primeros 2
                        $description = $paragraphMatches[0][0] . $paragraphMatches[0][1];
                      } else {
                        // Si no hay párrafos <p>, intentar dividir por <br> o doble salto de línea
                        $parts = preg_split('/(<br\s*\/?>|<br>|\n\n)/i', $description, 3, PREG_SPLIT_DELIM_CAPTURE);
                        if (count($parts) >= 3) {
                          // Hay al menos 2 separadores, tomar hasta el segundo
                          $description = $parts[0] . (isset($parts[1]) ? $parts[1] : '') . (isset($parts[2]) ? $parts[2] : '');
                        }
                      }
                      
                      // Verificar longitud: máximo 500 caracteres (texto plano)
                      $plainText = strip_tags($description);
                      if (mb_strlen($plainText) > 500) {
                        // Truncar a 500 caracteres, buscando el último espacio para no cortar palabras
                        $truncated = mb_substr($plainText, 0, 500);
                        $lastSpace = mb_strrpos($truncated, ' ');
                        if ($lastSpace !== false && $lastSpace > 400) {
                          $truncated = mb_substr($truncated, 0, $lastSpace);
                        }
                        
                        // Usar una función simple para truncar HTML manteniendo las etiquetas
                        $textLength = mb_strlen($truncated);
                        $currentLength = 0;
                        $result = '';
                        $inTag = false;
                        $tagBuffer = '';
                        
                        for ($i = 0; $i < mb_strlen($description); $i++) {
                          $char = mb_substr($description, $i, 1);
                          
                          if ($char === '<') {
                            $inTag = true;
                            $tagBuffer = $char;
                          } elseif ($char === '>') {
                            $inTag = false;
                            $tagBuffer .= $char;
                            $result .= $tagBuffer;
                            $tagBuffer = '';
                          } elseif ($inTag) {
                            $tagBuffer .= $char;
                          } else {
                            if ($currentLength < $textLength) {
                              $result .= $char;
                              $currentLength++;
                            } else {
                              break;
                            }
                          }
                        }
                        
                        // Cerrar cualquier etiqueta abierta
                        $description = $result . '...';
                      }
                    }
                  @endphp
                  @if($description)
                  <tr>
                    <td colspan="2" style="padding: 10px 15px 15px 15px;" class="mobile-padding">
                      <div style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 18px; line-height: 1.5; color: #182061;">
                        <span style="font-family: Arial, Helvetica, sans-serif; font-size: 18px; color: #182061;">{!! $description !!}</span>
                      </div>
                    </td>
                  </tr>
                  @endif
                  
                  <!-- New Design Section (below description) -->
                  <tr>
                    <td style="padding: 20px 0 0 0;">
                      <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #182061; border-radius: 0 50px 0 0; overflow: hidden;">
                        <!-- Title: VIVIENDA EXCLUSIVA EN -->
                        <tr>
                          <td style="padding: 30px 0;" class="mobile-padding" align="center">
                            <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 28px; font-weight: bold; color: #ffffff; line-height: 1.3; text-transform: uppercase; text-align: center;">
                              VIVIENDA EXCLUSIVA EN
                            </p>
                            @if($city || $province)
                            <p style="margin: 5px 0 0 0; font-family: Arial, Helvetica, sans-serif; font-size: 28px; color: #ffffff; line-height: 1.3; text-align: center;">
                              📍 {{ $city }}@if($province), {{ $province }}@endif
                            </p>
                            @endif
                          </td>
                        </tr>
                        
                        <!-- White Card with Image and Details -->
                        <tr>
                          <td style="padding: 0 100px 20px 100px;" class="mobile-padding">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #ffffff; border-radius: 40px;">
                              <tr>
                                <!-- Image with Discount Badge -->
                                <td width="280" valign="top" class="mobile-stack" style="width: 280px;">
                                  @if($mainImage)
                                  <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="position: relative;">
                                    <tr>
                                      <td style="position: relative; padding: 0;">
                                        <!-- Main Image -->
                                        <img src="{{$mainImage}}" alt="" style="display: block; width: 100%; max-width: 300px; height: 330px; object-fit: cover; border-radius: 40px;">
                                        {{-- <div style="display: block; width: 100%; max-width: 280px; height: 290px; object-fit: cover; border-radius: 40px; background-image: url({{ $mainImage }}); background-size: cover; background-position: center;" class="mobile-img">

                                          <!-- Discount Badge (positioned before image) -->
                                          @if($discountPercent && $discountPercent > 0)
                                          <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                              <td align="center" valign="middle">
                                                <div style="width: 70px; height: 70px; background-color: #ff4439; border-radius: 50%; border: 3px solid #ffffff;">
                                                  <span style="font-family: Arial, Helvetica, sans-serif; font-size: 24px; font-weight: bold; color: #ffffff; line-height: 70px; display: block; text-align: center;">{{ $discountPercent }}%</span>
                                                </div>
                                              </td>
                                            </tr>
                                          </table>
                                          @endif
                                          
                                        </div> --}}
                                      </td>
                                    </tr>
                                  </table>
                                  @endif
                                </td>
                                <!-- Property Details -->
                                <td valign="top" style="padding: 20px;" class="mobile-stack">
                                  <table role="presentation" cellspacing="5" cellpadding="0" border="0" width="100%">
                                    <!-- Discount -->
                                    @if($discountPercent && $discountPercent > 0)
                                    <tr>
                                      <td style="padding-bottom: 10px;">
                                        <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 18px; font-weight: bold; color: #FF6600;">
                                          ¡{{ $discountPercent }}% de descuento!
                                        </p>
                                      </td>
                                    </tr>
                                    @endif
                                    <!-- City, Province -->
                                    @if($city || $province)
                                    <tr>
                                      <td style="padding-bottom: 0;">
                                        <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 16px; color: #182061;">
                                          <b>🌐 {{ $city }}@if($province), {{ $province }}@endif</b>
                                        </p>
                                      </td>
                                    </tr>
                                    @endif
                                    
                                    <!-- Activo Type -->
                                    @if($activeTypeText)
                                    <tr>
                                      <td style="padding-bottom: 0;">
                                        <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 16px; color: #182061;">
                                          💼 Activo: <strong style="color: #182061;">{{ $activeTypeText }}</strong>
                                        </p>
                                      </td>
                                    </tr>
                                    @endif
                                    
                                    <!-- Reference -->
                                    @if($reference)
                                    <tr>
                                      <td style="padding-bottom: 0;">
                                        <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 16px; color: #182061;">
                                          💻 Referencia: <strong style="color: #182061;">{{ $reference }}</strong>
                                        </p>
                                      </td>
                                    </tr>
                                    @endif
                                    
                                    <!-- Area (Construido) -->
                                    @if($area)
                                    <tr>
                                      <td style="padding-bottom: 0;">
                                        <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 16px; color: #182061;">
                                          🏠 Construido: <strong style="color: #182061;">{{ $area }} m²</strong>
                                        </p>
                                      </td>
                                    </tr>
                                    @endif
                                    
                                    <!-- Valuation -->
                                    @if($appraisalValue > 0)
                                    <tr>
                                      <td style="padding-bottom: 0;">
                                        <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 16px; color: #182061;">
                                          💰 Valoración: <strong style="color: #182061;">{{ number_format($appraisalValue, 0, ',', '.') }} €</strong>
                                        </p>
                                      </td>
                                    </tr>
                                    @endif
                                    
                                    <!-- Minimum Price -->
                                    @if($minimumBid > 0)
                                    <tr>
                                      <td style="padding-bottom: 15px;">
                                        <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 16px; color: #182061;">
                                          💵 Precio mínimo: <strong style="color: #182061;">{{ number_format($minimumBid, 0, ',', '.') }} €</strong>
                                        </p>
                                      </td>
                                    </tr>
                                    @endif
                                    
                                    <!-- CTA Button -->
                                    <tr>
                                      <td>
                                        <a href="{{ $auction->path ?? url('/propiedades/' . $auction->link_rewrite) }}" target="_blank" style="display: inline-block; padding: 12px 30px; background-color: #182061; color: #ffffff; text-decoration: none; border-radius: 6px; font-family: Arial, Helvetica, sans-serif; font-size: 14px; font-weight: bold; text-transform: uppercase;">
                                          CONTÁCTANOS
                                        </a>
                                      </td>
                                    </tr>
                                  </table>
                                </td>
                              </tr>
                            </table>
                          </td>
                        </tr>
                        
                        <!-- Urgency Messages -->
                        <tr>
                          <td style="padding: 0 30px 25px 30px;" class="mobile-padding" align="center">
                            <p style="margin: 0 0 8px 0; font-family: Arial, Helvetica, sans-serif; font-size: 40px; font-weight: bold; color: #ffffff; text-align: center; text-transform: uppercase;">
                              ¡QUEDAN POCOS DÍAS!
                            </p>
                            <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 26px; color: #ffffff; text-align: center; text-transform: uppercase;">
                              ¡Disponible por tiempo limitado!
                            </p>
                          </td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                </table>
                <!-- END ITEM -->
              @endforeach

            </td>
          </tr>

          <!-- CTA Button -->
          @if(isset($property_url) || isset($cta_text))
          <tr>
            <td align="center" style="padding: 10px 40px 30px 40px;" class="mobile-padding">
              <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                <tr>
                  <td align="center" style="border-radius: 6px; background-color: {{ $brand_accent ?? '#DF5E46' }};">
                    <a href="{{ $property_url ?? url('/propiedades') }}" target="_blank" style="display: inline-block; padding: 16px 40px; font-family: Arial, Helvetica, sans-serif; font-size: 16px; font-weight: bold; color: #ffffff; text-decoration: none; border-radius: 6px;">{{ $cta_text ?? 'Ver todas las propiedades' }}</a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          @endif

          <!-- Secondary CTA -->
          <tr>
            <td align="center" style="padding: 40px;" class="mobile-padding">
              <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 24px; color: #666666;">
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

          <!-- Social Media Links (3 columns) -->
          <tr>
            <td style="padding: 30px 40px 20px 40px; background-color: #ffffff;" class="mobile-padding">
              <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                  <!-- LinkedIn -->
                  <td width="33.33%" align="center" valign="middle" class="mobile-stack" style="padding: 0 10px;">
                    <a href="{{ $social_linkedin ?? '{{ config('brand.social.linkedin') }}' }}" target="_blank" style="text-decoration: none; display: block;">
                      <img src="{{ url('/email_assets/linkedin.jpg') }}" alt="LinkedIn" width="200" style="display: block; width: 100%; max-width: 200px; height: auto; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
                    </a>
                  </td>
                  <!-- Instagram -->
                  <td width="33.33%" align="center" valign="middle" class="mobile-stack" style="padding: 0 10px;">
                    <a href="{{ $social_instagram ?? '{{ config('brand.social.instagram') }}' }}" target="_blank" style="text-decoration: none; display: block;">
                      <img src="{{ url('/email_assets/instagram.jpg') }}" alt="Instagram" width="200" style="display: block; width: 100%; max-width: 200px; height: auto; margin: 0 auto; border: 0; outline: none; text-decoration: none;" class="mobile-img" />
                    </a>
                  </td>
                  <!-- Web -->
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
              <p style="margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.5; color: #888888; text-align: center; font-style: italic;">
                {{ $legal_text ?? __('emails.layout.disclaimerWelcome') }}
              </p>
              <p style="margin: 15px 0 0 0; font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.5; color: #888888; text-align: center;">
                Si ya no deseas recibir estas notificaciones, puedes desactivarlas en tu perfil.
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