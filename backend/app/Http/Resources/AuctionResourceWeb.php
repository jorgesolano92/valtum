<?php

namespace App\Http\Resources;

use App\Models\Active;
use App\Models\ActiveImages;
use App\Models\Favorite;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

class AuctionResourceWeb extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $active = Active::with('province')->find($this->active_id);

        $images = ActiveImagesResource::collection(
            ActiveImages::with('image')
                ->where('active_images.active_id', '=', $this->active_id)
                ->get()
        );

        $imagesArray = $images->toArray($request);
        $imagesArray = $this->applyImageFallbackOrder($imagesArray, $active);

        // En listados web solo devolvemos la imagen principal. En detalle o uso interno (toArray(null)) todas.
        $isWebListRequest = $request && !$request->route('guid');

        if ($isWebListRequest && count($imagesArray) > 1) {
            $imagesArray = [reset($imagesArray)];
        }

        return array_merge(
            $this->resource->toArray(),
            Auth::id() ? [
                'favorite' => Favorite::where('favorites.auction_id', '=', $this->id)
                    ->where('favorites.user_id', '=', Auth::id())
                    ->first() ? 1 : 0,
            ] : ['favorite' => null],
            [
                'images' => $imagesArray,
                'street_view_url' => $active->street_view_url ?? null,
                'street_view_status' => $active->street_view_status ?? null,
                'catastro_url' => $active->catastro_url ?? null,
                'catastro_foto_url' => $active->catastro_foto_url ?? null,
                'catastro_foto_status' => $active->catastro_foto_status ?? null,
                'cadastral_reference' => $active->cadastral_reference ?? null,
                'technical_archive' => (new ArchiveResource($this->whenLoaded('technicalArchive'))),
                'description_archive' => (new ArchiveResource($this->whenLoaded('descriptionArchive'))),
                'land_registry_archive' => (new ArchiveResource($this->whenLoaded('landRegistryArchive'))),
                'conditions_archive' => (new ArchiveResource($this->whenLoaded('conditionsArchive'))),
                'technical_archive_two' => (new ArchiveResource($this->whenLoaded('technicalArchiveTwo'))),
                'description_archive_two' => (new ArchiveResource($this->whenLoaded('descriptionArchiveTwo'))),
                'land_registry_archive_two' => (new ArchiveResource($this->whenLoaded('landRegistryArchiveTwo'))),
                'conditions_archive_two' => (new ArchiveResource($this->whenLoaded('conditionsArchiveTwo'))),
            ],
        );
    }

    /**
     * Orden de imágenes:
     * 1) fotos propias del activo
     * 2) foto fachada Catastro
     * 3) Street View
     *
     * Si la galería solo tiene Street View generado, Catastro puede adelantarlo.
     */
    private function applyImageFallbackOrder(array $imagesArray, ?Active $active): array
    {
        if (!$active) {
            return $imagesArray;
        }

        $own = [];
        $streetViewFromGallery = [];

        foreach ($imagesArray as $image) {
            if ($this->isStreetViewImage($image)) {
                $streetViewFromGallery[] = $image;
                continue;
            }
            if ($this->isCatastroFotoImage($image)) {
                // Prefer the persisted URL field if present; skip duplicate gallery entry.
                continue;
            }
            $own[] = $image;
        }

        if (!empty($own)) {
            return array_values($own);
        }

        $fallback = [];

        if (!empty($active->catastro_foto_url)) {
            $fallback[] = [
                'id' => 0,
                'name' => 'catastro_fachada',
                'path' => $active->catastro_foto_url,
                'path_pdf' => null,
                'catastro_foto' => true,
            ];
        }

        if (!empty($active->street_view_url)) {
            $fallback[] = [
                'id' => 0,
                'name' => 'street_view',
                'path' => $active->street_view_url,
                'path_pdf' => null,
                'street_view' => true,
            ];
        } elseif (!empty($streetViewFromGallery)) {
            $fallback = array_merge($fallback, $streetViewFromGallery);
        }

        return !empty($fallback) ? array_values($fallback) : array_values($imagesArray);
    }

    private function isStreetViewImage(array $image): bool
    {
        if (!empty($image['street_view'])) {
            return true;
        }

        $haystack = strtolower(trim(($image['name'] ?? '') . ' ' . ($image['path'] ?? '')));

        return str_contains($haystack, 'street-view')
            || str_contains($haystack, 'street_view')
            || str_contains($haystack, 'maps.googleapis.com/maps/api/streetview');
    }

    private function isCatastroFotoImage(array $image): bool
    {
        if (!empty($image['catastro_foto'])) {
            return true;
        }

        $haystack = strtolower(trim(($image['name'] ?? '') . ' ' . ($image['path'] ?? '')));

        return str_contains($haystack, 'catastro-fachada')
            || str_contains($haystack, 'catastro_fachada');
    }
}
