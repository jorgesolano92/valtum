<?php

namespace App\Services;

use App\Models\Active;
use App\Services\Catastro\CatastroFotoFachadaService;
use App\Services\Catastro\CatastroLinkService;
use App\Services\Google\GeocodingService;
use App\Services\Google\StreetViewService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ActiveLocationEnrichmentService
{
    /** Coordenadas por defecto del mapa en el backoffice (no son ubicación real). */
    private const DEFAULT_MAP_LAT = 41.0546247;
    private const DEFAULT_MAP_LNG = -4.806823;

    public function __construct(
        private GeocodingService $geocoding,
        private StreetViewService $streetView,
        private CatastroLinkService $catastro,
        private CatastroFotoFachadaService $catastroFoto
    ) {
    }

    public function enrich(Active $active, bool $force = false): Active
    {
        $this->ensureCatastroFotoColumns();
        $active->loadMissing('province');

        if (!$force && $this->isFullyEnriched($active)) {
            return $active;
        }

        if ($this->hasValidCoordinates($active)) {
            $this->enrichStreetView($active, $force);
        } else {
            $coords = $this->geocoding->geocode($this->buildAddress($active));
            if ($coords) {
                $active->lat = $coords['lat'];
                $active->lng = $coords['lng'];
                $this->enrichStreetView($active, $force);
            } else {
                $active->street_view_status = 'no_coordinates';
                $active->street_view_url = null;
            }
        }

        $this->refreshCatastro($active, $force);
        $this->enrichCatastroFoto($active, $force);

        Log::info('Activo enriquecido', [
            'active_id' => $active->id,
            'street_view_status' => $active->street_view_status,
            'catastro_foto_status' => $active->catastro_foto_status ?? null,
            'has_catastro' => (bool) $active->catastro_url,
        ]);

        return $active;
    }

    /**
     * Actualiza referencia catastral y enlace al visor (p. ej. al guardar desde el backoffice).
     */
    public function enrichCatastro(Active $active, bool $forceRecalculate = true): Active
    {
        $this->ensureCatastroFotoColumns();
        $active->loadMissing('province');
        $this->refreshCatastro($active, $forceRecalculate);
        $this->enrichCatastroFoto($active, $forceRecalculate);

        Log::info('Catastro actualizado', [
            'active_id' => $active->id,
            'cadastral_reference' => $active->cadastral_reference,
            'has_catastro_url' => (bool) $active->catastro_url,
            'catastro_foto_status' => $active->catastro_foto_status ?? null,
        ]);

        return $active;
    }

    private function refreshCatastro(Active $active, bool $forceRecalculate = false): void
    {
        $this->catastro->resolveAndStoreCadastralReference($active, $forceRecalculate);
        $active->catastro_url = $this->catastro->buildUrl($active);
        $active->save();
    }

    private function enrichCatastroFoto(Active $active, bool $force = false): void
    {
        if (!Schema::hasColumn('actives', 'catastro_foto_url')) {
            return;
        }

        $active->catastro_foto_checked_at = now();

        if ($force) {
            $this->catastroFoto->deleteCachedImage($active->id);
        }

        $result = $this->catastroFoto->cacheFacadePhoto(
            $active->id,
            $active->cadastral_reference,
            $force
        );

        $active->catastro_foto_status = $result['status'];
        $active->catastro_foto_url = $result['url'];
        $active->save();
    }

    private function enrichStreetView(Active $active, bool $force = false): void
    {
        $active->street_view_checked_at = now();

        if ($force) {
            $this->streetView->deleteCachedImage($active->id);
        }

        $panorama = $this->streetView->resolvePanorama($active->lat, $active->lng);

        if ($panorama['status'] === 'OK' && $panorama['lat'] && $panorama['lng']) {
            $cachedUrl = $this->streetView->cacheStaticImage(
                $active->id,
                $panorama['lat'],
                $panorama['lng'],
                $force
            );

            if ($cachedUrl) {
                $active->street_view_url = $cachedUrl;
                $active->street_view_status = 'ok';
                return;
            }

            $active->street_view_url = $this->streetView->buildStaticImageUrl($panorama['lat'], $panorama['lng']);
            $active->street_view_status = $cachedUrl === null && $active->street_view_url ? 'ok' : 'error';
            return;
        }

        $active->street_view_url = null;
        $active->street_view_status = 'unavailable';

        Log::info('Street View no disponible', [
            'active_id' => $active->id,
            'google_status' => $panorama['status'],
            'lat' => $active->lat,
            'lng' => $active->lng,
        ]);
    }

    private function isFullyEnriched(Active $active): bool
    {
        $hasStreetView = $active->street_view_status === 'ok'
            && $active->street_view_url
            && $this->isLocalStreetViewUrl($active->street_view_url);

        $hasCatastroFoto = !Schema::hasColumn('actives', 'catastro_foto_status')
            || in_array($active->catastro_foto_status, ['ok', 'unavailable', 'missing_rc'], true);

        return $hasStreetView && (bool) $active->catastro_url && $hasCatastroFoto;
    }

    private function isLocalStreetViewUrl(?string $url): bool
    {
        if (!$url) {
            return false;
        }

        return !str_contains($url, 'maps.googleapis.com');
    }

    private function buildAddress(Active $active): string
    {
        return trim(implode(', ', array_filter([
            $active->address,
            $active->city,
            optional($active->province)->name,
            'España',
        ])));
    }

    private function hasValidCoordinates(Active $active): bool
    {
        if ($active->lat === null || $active->lng === null || $active->lat === '' || $active->lng === '') {
            return false;
        }

        if (!is_numeric($active->lat) || !is_numeric($active->lng)) {
            return false;
        }

        $lat = (float) $active->lat;
        $lng = (float) $active->lng;

        if ($lat == 0.0 && $lng == 0.0) {
            return false;
        }

        if ($this->isDefaultMapCoordinates($lat, $lng)) {
            return false;
        }

        // España peninsular + islas (aprox.). Evita NaN o puntos fuera (ej. Argentina).
        return $lat >= 27 && $lat <= 44 && $lng >= -19 && $lng <= 5;
    }

    private function isDefaultMapCoordinates(float $lat, float $lng): bool
    {
        return abs($lat - self::DEFAULT_MAP_LAT) < 0.0001
            && abs($lng - self::DEFAULT_MAP_LNG) < 0.0001;
    }

    private function ensureCatastroFotoColumns(): void
    {
        if (Schema::hasColumn('actives', 'catastro_foto_url')) {
            return;
        }

        Schema::table('actives', function ($table) {
            if (!Schema::hasColumn('actives', 'catastro_foto_url')) {
                $table->text('catastro_foto_url')->nullable();
            }
            if (!Schema::hasColumn('actives', 'catastro_foto_status')) {
                $table->string('catastro_foto_status', 32)->nullable();
            }
            if (!Schema::hasColumn('actives', 'catastro_foto_checked_at')) {
                $table->timestamp('catastro_foto_checked_at')->nullable();
            }
        });
    }
}
