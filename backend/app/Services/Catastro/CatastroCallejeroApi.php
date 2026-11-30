<?php

namespace App\Services\Catastro;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CatastroCallejeroApi
{
    private const BASE_URL = 'http://ovc.catastro.meh.es/ovcservweb/OVCSWLocalizacionRC/OVCCallejero.asmx';

    /**
     * Búsqueda por calle/número (Consulta_DNPLOC).
     */
    public function resolveCadastralReference(
        string $province,
        string $municipality,
        string $streetType,
        string $streetName,
        string $streetNumber
    ): ?string {
        try {
            $response = Http::timeout(25)
                ->withHeaders(['User-Agent' => config('brand.user_agent')])
                ->get(self::BASE_URL . '/Consulta_DNPLOC', [
                    'Provincia' => $province,
                    'Municipio' => $municipality,
                    'Sigla' => $streetType,
                    'Calle' => $streetName,
                    'Numero' => $streetNumber,
                    'Bloque' => '',
                    'Escalera' => '',
                    'Planta' => '',
                    'Puerta' => '',
                ]);

            if (!$response->successful()) {
                return null;
            }

            $body = $response->body();
            if (str_contains($body, '<html') || str_contains($body, 'lerr')) {
                return null;
            }

            if (preg_match('/<pc1>([^<]+)<\/pc1>\s*<pc2>([^<]+)<\/pc2>/i', $body, $matches)) {
                $reference = strtoupper(preg_replace('/\s+/', '', $matches[1] . $matches[2]));
                return strlen($reference) >= 14 ? $reference : null;
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning('Catastro DNPLOC exception', ['message' => $e->getMessage()]);
            return null;
        }
    }
}
