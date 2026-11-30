<?php

namespace App\Services\Catastro;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CatastroReferenceApi
{
    private const BASE_URL = 'http://ovc.catastro.meh.es/ovcservweb/OVCSWLocalizacionRC/OVCCallejero.asmx';

    public function __construct(
        private CatastroMunicipalityResolver $municipalityResolver
    ) {
    }

    /**
     * Obtiene códigos de provincia/municipio y tipo urbano/rústico para la URL OVCConCiud.
     *
     * @return array{del: string, mun: string, urb_rus: string}|null
     */
    public function resolveLocationCodes(string $province, string $municipality, string $reference): ?array
    {
        $province = trim($province);
        $municipality = trim($municipality);
        $reference = strtoupper(preg_replace('/\s+/', '', $reference));

        if ($province === '' || $municipality === '' || strlen($reference) < 14) {
            return null;
        }

        $resolved = $this->municipalityResolver->resolve($province, $municipality);
        $catastroProvince = $resolved['province'] ?? strtoupper($province);
        $catastroMunicipality = $resolved['name'] ?? strtoupper($municipality);

        try {
            $response = Http::timeout(25)
                ->withHeaders(['User-Agent' => config('brand.user_agent')])
                ->get(self::BASE_URL . '/Consulta_DNPRC', [
                    'Provincia' => $catastroProvince,
                    'Municipio' => $catastroMunicipality,
                    'RefCat' => $reference,
                ]);

            if ($response->successful() && !$this->isHtmlErrorResponse($response->body())) {
                $parsed = $this->parseLocationCodesFromXml($response->body());
                if ($parsed) {
                    return $parsed;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Catastro Consulta_DNPRC exception', [
                'province' => $province,
                'municipality' => $municipality,
                'catastro_municipality' => $catastroMunicipality,
                'reference' => $reference,
                'message' => $e->getMessage(),
            ]);
        }

        if ($resolved) {
            return [
                'del' => $resolved['del'],
                'mun' => $resolved['mun'],
                'urb_rus' => 'U',
            ];
        }

        return null;
    }

    private function isHtmlErrorResponse(string $body): bool
    {
        return str_contains($body, '<html') || str_contains($body, '<lerr>');
    }

    /**
     * @return array{del: string, mun: string, urb_rus: string}|null
     */
    private function parseLocationCodesFromXml(string $xml): ?array
    {
        if (!preg_match('/<cp>(\d+)<\/cp>/i', $xml, $delMatch)) {
            return null;
        }

        if (!preg_match('/<cmc>(\d+)<\/cmc>/i', $xml, $munMatch)) {
            return null;
        }

        $urbRus = 'U';
        if (preg_match('/<cn>([^<]+)<\/cn>/i', $xml, $cnMatch)) {
            $urbRus = strtoupper(trim($cnMatch[1])) === 'RU' ? 'R' : 'U';
        }

        return [
            'del' => $delMatch[1],
            'mun' => $munMatch[1],
            'urb_rus' => $urbRus,
        ];
    }
}
