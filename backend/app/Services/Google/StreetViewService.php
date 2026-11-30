<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class StreetViewService
{
    /**
     * Busca la panorámica más cercana (punto exacto + radios configurables).
     *
     * @return array{status: string, lat: ?string, lng: ?string, radius_used: ?int}
     */
    public function resolvePanorama(string $lat, string $lng): array
    {
        $radii = config('services.google_maps.streetview_search_radii', [0, 50, 100, 200]);

        foreach ($radii as $radius) {
            $metadata = $this->getMetadata($lat, $lng, $radius > 0 ? $radius : null);

            if (($metadata['status'] ?? '') === 'OK') {
                $panoLat = $metadata['location']['lat'] ?? $lat;
                $panoLng = $metadata['location']['lng'] ?? $lng;

                return [
                    'status' => 'OK',
                    'lat' => (string) $panoLat,
                    'lng' => (string) $panoLng,
                    'radius_used' => $radius > 0 ? $radius : null,
                ];
            }

            $lastStatus = $metadata['status'] ?? 'UNKNOWN';
        }

        return [
            'status' => $lastStatus ?? 'ZERO_RESULTS',
            'lat' => null,
            'lng' => null,
            'radius_used' => null,
        ];
    }

    public function hasCoverage(string $lat, string $lng): bool
    {
        return $this->resolvePanorama($lat, $lng)['status'] === 'OK';
    }

    public function getMetadata(string $lat, string $lng, ?int $radiusMeters = null): array
    {
        $apiKey = config('services.google_maps.api_key');
        if (!$apiKey) {
            return ['status' => 'MISSING_API_KEY'];
        }

        $query = [
            'location' => $lat . ',' . $lng,
            'key' => $apiKey,
        ];

        if ($radiusMeters !== null && $radiusMeters > 0) {
            $query['radius'] = $radiusMeters;
        }

        $response = Http::timeout(15)->get('https://maps.googleapis.com/maps/api/streetview/metadata', $query);

        if (!$response->successful()) {
            Log::warning('Street View metadata HTTP error', [
                'lat' => $lat,
                'lng' => $lng,
                'radius' => $radiusMeters,
                'http_status' => $response->status(),
            ]);

            return ['status' => 'HTTP_ERROR'];
        }

        return $response->json() ?? ['status' => 'UNKNOWN'];
    }

    public function buildStaticImageUrl(string $lat, string $lng): ?string
    {
        $apiKey = config('services.google_maps.api_key');
        if (!$apiKey) {
            return null;
        }

        $size = config('services.google_maps.streetview_size', '600x400');

        return 'https://maps.googleapis.com/maps/api/streetview?' . http_build_query([
            'size' => $size,
            'location' => $lat . ',' . $lng,
            'fov' => 80,
            'pitch' => 0,
            'key' => $apiKey,
        ]);
    }

    public function cacheRelativePath(int $activeId): string
    {
        return 'street-view/' . $activeId . '.jpg';
    }

    public function deleteCachedImage(int $activeId): void
    {
        Storage::disk('public')->delete($this->cacheRelativePath($activeId));
    }

    /**
     * Descarga la imagen estática de Google y la guarda en storage local.
     * Una sola petición a la Static API por activo; el frontend sirve el fichero local.
     */
    public function cacheStaticImage(int $activeId, string $lat, string $lng, bool $force = false): ?string
    {
        if (!config('services.google_maps.streetview_cache_enabled', true)) {
            return $this->buildStaticImageUrl($lat, $lng);
        }

        $relativePath = $this->cacheRelativePath($activeId);
        $disk = Storage::disk('public');

        if (!$force && $disk->exists($relativePath)) {
            return $disk->url($relativePath);
        }

        $googleUrl = $this->buildStaticImageUrl($lat, $lng);
        if (!$googleUrl) {
            return null;
        }

        $response = Http::timeout(30)->get($googleUrl);

        if (!$response->successful() || $response->body() === '') {
            Log::warning('Street View static download failed', [
                'active_id' => $activeId,
                'http_status' => $response->status(),
            ]);

            return null;
        }

        $contentType = $response->header('Content-Type');
        if ($contentType && !str_starts_with($contentType, 'image/')) {
            Log::warning('Street View static response is not an image', [
                'active_id' => $activeId,
                'content_type' => $contentType,
            ]);

            return null;
        }

        $disk->makeDirectory('street-view');
        $disk->put($relativePath, $response->body());

        return $disk->url($relativePath);
    }
}
