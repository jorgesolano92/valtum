<?php

namespace App\Services\Catastro;

use App\Models\Active;

class CatastroLinkService
{
    public function __construct(
        private CatastroCoordinatesApi $coordinatesApi,
        private CatastroCallejeroApi $callejeroApi,
        private CatastroReferenceApi $referenceApi,
        private CatastroMunicipalityResolver $municipalityResolver
    ) {
    }

    /**
     * Genera enlace a la ficha descriptiva del Catastro (OVCConCiud.aspx).
     */
    public function buildUrl(Active $active): ?string
    {
        $active->loadMissing('province');
        $reference = $this->resolveCadastralReference($active);

        if ($reference) {
            return $this->buildPropertySheetUrl($reference, $active)
                ?? $this->buildMapUrlByReference($reference);
        }

        return $this->buildCoordinatesSearchUrl($active);
    }

    /**
     * Resuelve RC y la persiste en el activo si procede.
     * Prioridad: referencia manual válida → coordenadas → dirección.
     */
    public function resolveAndStoreCadastralReference(Active $active, bool $forceRecalculate = false): ?string
    {
        $manual = $this->normalizeCadastralReference($active->cadastral_reference);
        if ($manual) {
            $active->cadastral_reference = $manual;

            return $manual;
        }

        if (!$forceRecalculate && $active->cadastral_reference) {
            return null;
        }

        $reference = $this->lookupCadastralReference($active);

        if ($reference) {
            $active->cadastral_reference = $reference;
        } elseif ($forceRecalculate) {
            $active->cadastral_reference = null;
        }

        return $reference;
    }

    private function resolveCadastralReference(Active $active, bool $forceRecalculate = false): ?string
    {
        $manual = $this->normalizeCadastralReference($active->cadastral_reference);
        if ($manual) {
            return $manual;
        }

        if (!$forceRecalculate && $active->cadastral_reference) {
            return null;
        }

        return $this->lookupCadastralReference($active);
    }

    private function lookupCadastralReference(Active $active): ?string
    {
        $active->loadMissing('province');

        if ($active->lat && $active->lng) {
            $reference = $this->coordinatesApi->resolveCadastralReference(
                (string) $active->lat,
                (string) $active->lng
            );
            if ($reference) {
                return $reference;
            }
        }

        return $this->resolveFromAddress($active);
    }

    private function resolveFromAddress(Active $active): ?string
    {
        $province = optional($active->province)->name;
        $municipality = $active->city;
        $parsed = $this->parseStreetAddress($active->address);

        if (!$province || !$municipality || !$parsed) {
            return null;
        }

        $resolved = $this->municipalityResolver->resolve($province, $municipality);
        $catastroProvince = $resolved['province'] ?? strtoupper($province);
        $catastroMunicipality = $resolved['name'] ?? strtoupper($municipality);

        return $this->callejeroApi->resolveCadastralReference(
            $catastroProvince,
            $catastroMunicipality,
            $parsed['type'],
            $parsed['name'],
            $parsed['number']
        );
    }

    /**
     * @return array{type: string, name: string, number: string}|null
     */
    private function parseStreetAddress(?string $address): ?array
    {
        if (!$address) {
            return null;
        }

        $normalized = trim(preg_replace('/\s+/', ' ', $address));

        if (preg_match(
            '/^(CALLE|C\/|C\.|CL|AV|AVENIDA|AVDA|PLAZA|PZ|PS|PASEO|CAMINO|CM|CARRETERA|CTRA|RONDA|RD)\.?\s+(.+?)[,\s]+(\d+\w*)/iu',
            $normalized,
            $matches
        )) {
            return [
                'type' => $this->mapStreetType($matches[1]),
                'name' => trim($matches[2]),
                'number' => trim($matches[3]),
            ];
        }

        if (preg_match('/^(.+?)[,\s]+(\d+\w*)$/u', $normalized, $matches)) {
            return [
                'type' => 'CL',
                'name' => trim($matches[1]),
                'number' => trim($matches[2]),
            ];
        }

        return null;
    }

    private function mapStreetType(string $raw): string
    {
        $key = strtoupper(preg_replace('/[^A-Z]/', '', $raw));

        return match ($key) {
            'AV', 'AVENIDA', 'AVDA' => 'AV',
            'PZ', 'PLAZA' => 'PZ',
            'PS', 'PASEO' => 'PS',
            'CM', 'CAMINO' => 'CM',
            'CTRA', 'CARRETERA' => 'CR',
            'RD', 'RONDA' => 'RD',
            default => 'CL',
        };
    }

    private function buildPropertySheetUrl(string $reference, Active $active): ?string
    {
        $codes = $this->referenceApi->resolveLocationCodes(
            (string) optional($active->province)->name,
            (string) $active->city,
            $reference
        );

        if (!$codes) {
            return null;
        }

        return 'https://www1.sedecatastro.gob.es/CYCBienInmueble/OVCConCiud.aspx?' . http_build_query([
            'del' => $codes['del'],
            'mun' => $codes['mun'],
            'UrbRus' => $codes['urb_rus'],
            'RefC' => $reference,
            'Apenom' => '',
            'esBice' => '',
            'RCBice1' => '',
            'RCBice2' => '',
            'DenoBice' => '',
            'from' => 'nuevoVisor',
            'ZV' => 'NO',
            'anyoZV' => '',
        ]);
    }

    private function buildMapUrlByReference(string $reference): string
    {
        return 'https://www1.sedecatastro.gob.es/Cartografia/mapa.aspx?' . http_build_query([
            'refcat' => $reference,
        ]);
    }

    /**
     * Fallback: búsqueda manual por coordenadas en la sede (pestaña COORDENADAS).
     */
    private function buildCoordinatesSearchUrl(Active $active): ?string
    {
        if (!$active->lat || !$active->lng) {
            return 'https://www1.sedecatastro.gob.es/CYCBienInmueble/OVCBusqueda.aspx';
        }

        return 'https://www1.sedecatastro.gob.es/CYCBienInmueble/OVCBusqueda.aspx?' . http_build_query([
            'from' => 'OVCBusqueda',
            'pest' => 'coordenadas',
            'x' => (string) $active->lng,
            'y' => (string) $active->lat,
            'srs' => 'EPSG:4326',
        ]);
    }

    private function normalizeCadastralReference(?string $reference): ?string
    {
        if (!$reference) {
            return null;
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', $reference));

        return strlen($normalized) >= 14 ? $normalized : null;
    }
}
