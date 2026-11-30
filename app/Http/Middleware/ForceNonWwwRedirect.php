<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForceNonWwwRedirect
{
    /**
     * Redirección 301 www → no-www (cuando la petición pasa por Laravel).
     * La redirección global del dominio requiere además configuración en Nginx/Apache.
     */
    public function handle(Request $request, Closure $next)
    {
        // El preflight CORS (OPTIONS) no puede seguir redirecciones; la API debe responder en el mismo host.
        if ($request->isMethod('OPTIONS') || $request->is('api/*')) {
            return $next($request);
        }

        $host = $request->getHost();

        if (str_starts_with($host, 'www.')) {
            $targetHost = substr($host, 4);
            $url = $request->getScheme() . '://' . $targetHost . $request->getRequestUri();

            return redirect()->away($url, 301);
        }

        return $next($request);
    }
}
