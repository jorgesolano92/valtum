<?php

namespace App\Services\Catastro;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CatastroCoordinatesApi
{
    private const BASE_URL = 'http://ovc.catastro.meh.es/ovcservweb/OVCSWLocalizacionRC/OVCCoordenadas.asmx';

    /**
     * Obtiene la referencia catastral más cercana a unas coordenadas WGS84.
     */
    public function resolveCadastralReference(string $lat, string $lng): ?string
    {
        $reference = $this->fetchFromEndpoint('Consulta_RCCOOR', $lat, $lng);
        if ($reference) {
            return $reference;
        }

        return $this->fetchFromDistanciaEndpoint($lat, $lng);
    }

    private function fetchFromEndpoint(string $endpoint, string $lat, string $lng): ?string
    {
        try {
            $response = $this->httpClient()->get(self::BASE_URL . '/' . $endpoint, [
                'SRS' => 'EPSG:4326',
                'Coordenada_X' => $lng,
                'Coordenada_Y' => $lat,
            ]);

            if (!$response->successful() || $this->isHtmlErrorResponse($response->body())) {
                return null;
            }

            return $this->parseCadastralReferenceFromXml($response->body());
        } catch (\Throwable $e) {
            Log::warning('Catastro OVC ' . $endpoint . ' exception', [
                'lat' => $lat,
                'lng' => $lng,
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function fetchFromDistanciaEndpoint(string $lat, string $lng): ?string
    {
        try {
            $response = $this->httpClient()->get(
                self::BASE_URL . '/Consulta_RCCOOR_Distancia',
                [
                    'SRS' => 'EPSG:4326',
                    'Coordenada_X' => $lng,
                    'Coordenada_Y' => $lat,
                ]
            );

            if (!$response->successful() || $this->isHtmlErrorResponse($response->body())) {
                Log::warning('Catastro OVC Distancia sin respuesta válida', [
                    'lat' => $lat,
                    'lng' => $lng,
                    'http_status' => $response->status(),
                ]);
                return null;
            }

            return $this->parseClosestFromDistanciaXml($response->body());
        } catch (\Throwable $e) {
            Log::warning('Catastro OVC Distancia exception', [
                'lat' => $lat,
                'lng' => $lng,
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function httpClient()
    {
        return Http::timeout(25)
            ->withHeaders(['User-Agent' => config('brand.user_agent')]);
    }

    private function isHtmlErrorResponse(string $body): bool
    {
        return str_contains($body, '<html') || str_contains($body, 'No se puede procesar');
    }

    private function parseCadastralReferenceFromXml(string $xml): ?string
    {
        if (str_contains($xml, '<lerr>')) {
            return null;
        }

        if (preg_match('/<pc1>([^<]+)<\/pc1>\s*<pc2>([^<]+)<\/pc2>/i', $xml, $matches)) {
            return $this->combineReference($matches[1], $matches[2]);
        }

        return null;
    }

    /**
     * Elige la parcela más cercana del listado Consulta_RCCOOR_Distancia.
     */
    private function parseClosestFromDistanciaXml(string $xml): ?string
    {
        if (!preg_match_all(
            '/<pcd>.*?<pc1>([^<]+)<\/pc1>\s*<pc2>([^<]+)<\/pc2>.*?<dis>([^<]+)<\/dis>.*?<\/pcd>/s',
            $xml,
            $matches,
            PREG_SET_ORDER
        )) {
            return null;
        }

        usort($matches, fn ($a, $b) => (float) $a[3] <=> (float) $b[3]);

        return $this->combineReference($matches[0][1], $matches[0][2]);
    }

    private function combineReference(string $pc1, string $pc2): ?string
    {
        $reference = strtoupper(preg_replace('/\s+/', '', $pc1 . $pc2));

        return strlen($reference) >= 14 ? $reference : null;
    }
}
