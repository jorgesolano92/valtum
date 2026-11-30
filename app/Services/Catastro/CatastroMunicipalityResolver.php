<?php

namespace App\Services\Catastro;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CatastroMunicipalityResolver
{
    private const BASE_URL = 'http://ovc.catastro.meh.es/ovcservweb/OVCSWLocalizacionRC/OVCCallejero.asmx';

    private const CACHE_TTL_SECONDS = 604800; // 7 días

    /**
     * Resuelve provincia/municipio del activo al nombre y códigos oficiales del Catastro.
     *
     * @return array{province: string, name: string, del: string, mun: string}|null
     */
    public function resolve(string $provinceName, string $cityName): ?array
    {
        $provinceName = trim($provinceName);
        $cityName = trim($cityName);

        if ($provinceName === '' || $cityName === '') {
            return null;
        }

        $catastroProvince = $this->resolveProvinceName($provinceName);
        if (!$catastroProvince) {
            return null;
        }

        $candidates = $this->searchMunicipalities($catastroProvince, $cityName);
        if (empty($candidates)) {
            $candidates = $this->getMunicipalities($catastroProvince);
        }

        $match = $this->pickBestMatch($cityName, $candidates);
        if (!$match) {
            Log::info('Catastro: municipio no resuelto', [
                'province' => $provinceName,
                'city' => $cityName,
                'catastro_province' => $catastroProvince,
            ]);

            return null;
        }

        return [
            'province' => $catastroProvince,
            'name' => $match['name'],
            'del' => $match['del'],
            'mun' => $match['mun'],
        ];
    }

    private function resolveProvinceName(string $provinceName): ?string
    {
        $needle = $this->normalizeForMatch($provinceName);

        foreach ($this->getProvinces() as $officialName) {
            if ($this->normalizeForMatch($officialName) === $needle) {
                return $officialName;
            }
        }

        foreach ($this->getProvinces() as $officialName) {
            $officialNorm = $this->normalizeForMatch($officialName);
            if (str_contains($officialNorm, $needle) || str_contains($needle, $officialNorm)) {
                return $officialName;
            }
        }

        return strtoupper($provinceName);
    }

    /**
     * @return list<string>
     */
    private function getProvinces(): array
    {
        return Cache::remember('catastro.provinces', self::CACHE_TTL_SECONDS, function () {
            try {
                $response = $this->httpClient()->get(self::BASE_URL . '/ConsultaProvincia');
                if (!$response->successful()) {
                    return [];
                }

                if (!preg_match_all('/<np>([^<]+)<\/np>/i', $response->body(), $matches)) {
                    return [];
                }

                return array_map('trim', $matches[1]);
            } catch (\Throwable $e) {
                Log::warning('Catastro ConsultaProvincia exception', ['message' => $e->getMessage()]);

                return [];
            }
        });
    }

    /**
     * Búsqueda acotada por API (nombre contiene la cadena).
     *
     * @return list<array{name: string, del: string, mun: string}>
     */
    private function searchMunicipalities(string $catastroProvince, string $cityName): array
    {
        $queries = array_unique(array_filter([
            $cityName,
            $this->baseName($cityName),
            $this->firstToken($cityName),
        ]));

        $results = [];
        foreach ($queries as $query) {
            foreach ($this->fetchMunicipalities($catastroProvince, $query) as $municipality) {
                $key = $municipality['del'] . '-' . $municipality['mun'];
                $results[$key] = $municipality;
            }
        }

        return array_values($results);
    }

    /**
     * @return list<array{name: string, del: string, mun: string}>
     */
    private function getMunicipalities(string $catastroProvince): array
    {
        return $this->fetchMunicipalities($catastroProvince, '');
    }

    /**
     * @return list<array{name: string, del: string, mun: string}>
     */
    private function fetchMunicipalities(string $catastroProvince, string $filter): array
    {
        $cacheKey = 'catastro.municipalities.' . $this->normalizeForMatch($catastroProvince) . '.' . $this->normalizeForMatch($filter);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($catastroProvince, $filter) {
            try {
                $response = $this->httpClient()->get(self::BASE_URL . '/ConsultaMunicipio', [
                    'Provincia' => $catastroProvince,
                    'Municipio' => strtoupper($filter),
                ]);

                if (!$response->successful() || str_contains($response->body(), '<lerr>')) {
                    return [];
                }

                return $this->parseMunicipalitiesXml($response->body());
            } catch (\Throwable $e) {
                Log::warning('Catastro ConsultaMunicipio exception', [
                    'province' => $catastroProvince,
                    'filter' => $filter,
                    'message' => $e->getMessage(),
                ]);

                return [];
            }
        });
    }

    /**
     * @return list<array{name: string, del: string, mun: string}>
     */
    private function parseMunicipalitiesXml(string $xml): array
    {
        if (!preg_match_all(
            '/<muni>\s*<nm>([^<]*)<\/nm>\s*<loine>\s*<cp>(\d+)<\/cp>\s*<cm>(\d+)<\/cm>/s',
            $xml,
            $matches,
            PREG_SET_ORDER
        )) {
            return [];
        }

        $municipalities = [];
        foreach ($matches as $match) {
            $municipalities[] = [
                'name' => trim($match[1]),
                'del' => $match[2],
                'mun' => $match[3],
            ];
        }

        return $municipalities;
    }

    /**
     * @param  list<array{name: string, del: string, mun: string}>  $candidates
     * @return array{name: string, del: string, mun: string}|null
     */
    private function pickBestMatch(string $cityName, array $candidates): ?array
    {
        if (empty($candidates)) {
            return null;
        }

        $cityNorm = $this->normalizeForMatch($cityName);
        $cityBase = $this->normalizeForMatch($this->baseName($cityName));

        $best = null;
        $bestScore = -1;

        foreach ($candidates as $candidate) {
            $score = $this->scoreMunicipality($cityNorm, $cityBase, $candidate);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $bestScore >= 70 ? $best : null;
    }

    /**
     * @param  array{name: string, del: string, mun: string}  $candidate
     */
    private function scoreMunicipality(string $cityNorm, string $cityBase, array $candidate): int
    {
        $nameNorm = $this->normalizeForMatch($candidate['name']);
        $nameBase = $this->normalizeForMatch($this->baseName($candidate['name']));

        if ($cityNorm === $nameNorm || $cityBase === $nameBase) {
            return 100;
        }

        if ($cityBase !== '' && ($cityBase === $nameBase || str_starts_with($nameBase, $cityBase) || str_starts_with($cityBase, $nameBase))) {
            return 95;
        }

        if ($cityNorm !== '' && (str_contains($nameNorm, $cityNorm) || str_contains($cityNorm, $nameBase))) {
            return 85;
        }

        similar_text($cityBase, $nameBase, $percent);

        return (int) round($percent);
    }

    private function baseName(string $value): string
    {
        $value = trim($value);

        if (preg_match('/^([^(]+)/u', $value, $matches)) {
            return trim($matches[1]);
        }

        return $value;
    }

    private function firstToken(string $value): string
    {
        $parts = preg_split('/[\s,(]+/u', trim($value));

        return $parts[0] ?? $value;
    }

    private function normalizeForMatch(string $value): string
    {
        $value = strtoupper(trim(preg_replace('/\s+/', ' ', $value)));
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        if ($ascii !== false) {
            $value = $ascii;
        }

        return preg_replace('/[^A-Z0-9]/', '', $value) ?? '';
    }

    private function httpClient()
    {
        return Http::timeout(25)
            ->withHeaders(['User-Agent' => config('brand.user_agent')]);
    }
}
