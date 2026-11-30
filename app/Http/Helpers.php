<?php

/**
 * Composes a filename appending an extension and date to it.
 *
 * @param  array(string)  $filename
 * @param  string  $extension
 * @return string
 */
if (!function_exists('composeFilename')) {

	function composeFilename($filename, $extension)
	{
		// Agregar timestamp con microsegundos para mayor unicidad
		$filename[] = '-'.date('Ymd-His').'-'.substr(microtime(), 2, 6);

		return strtolower( str_replace(' ', '-', implode('-', $filename) ) . '.' . $extension );
	}
}

/**
 * Makes a curl call to check if a URL returns 404 or not.
 *
 * @param  string  $url
 * @return boolean
 */
if (!function_exists('checkUrl')) {

	function checkUrl($url)
	{
		if ($url === brand_url() || $url === rtrim(brand_url(), '/')) {
			return false;
		}
		$handle = curl_init($url);
		curl_setopt($handle, CURLOPT_RETURNTRANSFER, TRUE);
		$response = curl_exec($handle);
		$httpCode = curl_getinfo($handle, CURLINFO_HTTP_CODE);
		curl_close($handle);
		return $httpCode != 404 && $httpCode != 503;
	}
}

/**
 * Download from a URL and save in 'wp-documents', only used for data migration.
 *
 * @param  string  $url
 * @return string | null
 */
if (!function_exists('migrateDocuments')) {

	function migrateDocuments($url)
	{
		if (checkUrl($url))
		{
			$fullpath_parts = explode('/', $url);
			$filename = array_pop($fullpath_parts);
			$filename_parts = explode('.', $filename);
			$ext = array_pop($filename_parts);
			$name = implode($filename_parts);

			Storage::disk('wp-documents')->put($name . '.' . $ext, fopen($url, 'r'));

			return Storage::disk('wp-documents')->url($name . '.' . $ext);

		} else { return null; }
	}
}

/**
 * Converts a string with a price (format used: "1.234,56 €") into a float.
 *
 * @param  string  $string
 * @return float
 */
if (!function_exists('priceval')) {

	function priceval($string)
	{
		$string = str_replace('m²', '', $string);
		$string = str_replace('€', '', $string);
		$string = str_replace('.', '', $string);
		$string = str_replace(',', '.', $string);
		return floatval($string);
	}
}

if (!function_exists('brand_name')) {

	function brand_name(): string
	{
		return config('brand.name', config('app.name', 'Platform'));
	}
}

if (!function_exists('brand_url')) {

	function brand_url(string $path = ''): string
	{
		$base = rtrim(config('brand.url', config('app.url', 'http://localhost')), '/');

		if ($path === '') {
			return $base;
		}

		return $base . '/' . ltrim($path, '/');
	}
}

if (!function_exists('brand_email')) {

	function brand_email(string $key = 'contact'): string
	{
		return config("brand.emails.{$key}", config('mail.from.address', 'info@example.com'));
	}
}

if (!function_exists('brand_listing_description')) {

	function brand_listing_description(): string
	{
		$name = strtoupper(brand_name());
		$host = parse_url(brand_url(), PHP_URL_HOST) ?: brand_url();
		$email = brand_email('contact');
		$phone = config('brand.phone');
		$phoneLine = $phone ? " o llámanos a nuestro teléfono {$phone}" : '';

		return nl2br("Somos {$name}, entidad especializada en la realización de activos procedente de ejecuciones hipotecaria y procedimientos concursales.
         
        INFORMACIÓN DE INTERÉS:
        •              Inmueble procedente de ejecución hipotecaria en fase de cesión de remate
        •              Operación no hipotecable
        •              Visitas no disponibles
        •              Situación posesoria desconocida
        •              Deudas pendientes asociadas al inmueble desconocidas y asumidas por el adquirente (ejemplo IBI, tasas de basura, comunidad de propietarios…)
        •              Impuestos transmisión asumidos por el adquirente
        •              Nuestro equipo legal podrá tramitar el procedimiento judicial hasta la obtención de las llaves (consulta nuestros precios)
         
        ¿Quieres saber más? Regístrate de forma gratuita en nuestra página web para estar al día de las oportunidades de inversión que vamos publicando y poder presentar tu oferta. En la web podrás acceder a la información del activo (certificación catastral, dirección…)
         
        Contacta con nosotros y te explicaremos el procedimiento.
         
        Te acompañaremos hasta la toma de posesión.
         
        Para más información accede a nuestra página web {$host} o mándanos un email a nuestro correo {$email}{$phoneLine}.");
	}
}

if (!function_exists('brand_slug')) {

	function brand_slug(): string
	{
		return config('brand.slug', 'oportunalia');
	}
}

if (!function_exists('brand_academy_label')) {

	function brand_academy_label(): string
	{
		return config('brand.academy_label', brand_name() . '_academy');
	}
}

if (!function_exists('brand_asset')) {

	function brand_asset(string $key): string
	{
		$path = config("brand.assets.{$key}", '');
		if (!$path) {
			return '';
		}
		if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
			return $path;
		}
		return url($path);
	}
}

if (!function_exists('brand_public_path')) {

	/** Ruta filesystem bajo public/ para assets de marca (PDF, etc.). */
	function brand_public_path(string $key, string $fallback = ''): string
	{
		$path = config("brand.assets.{$key}", '') ?: $fallback;
		if (!$path) {
			return '';
		}
		if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
			return $path;
		}
		return public_path(ltrim($path, '/'));
	}
}

if (!function_exists('brand_color_primary')) {

	function brand_color_primary(): string
	{
		return config('brand.colors.primary', '#21B6B0');
	}
}

if (!function_exists('brand_color_accent')) {

	function brand_color_accent(): string
	{
		return config('brand.colors.accent', '#DF5E46');
	}
}
