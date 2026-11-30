<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Test {{ config('brand.name') }}</title>
  <base href="/">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/x-icon" href="favicon.ico">
<link rel="stylesheet" href="styles.css"></head>
<body>
  <div>
    <p>Bienvenido a {{ config('brand.name') }}, conectado a traves de ruta: {{$msj}}</p>
  </div>
</body>
</html>
