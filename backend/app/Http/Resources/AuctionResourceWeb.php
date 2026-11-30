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
        if (empty($imagesArray) && $active && $active->street_view_url) {
            $imagesArray = [[
                'id' => 0,
                'name' => 'street_view',
                'path' => $active->street_view_url,
                'path_pdf' => null,
                'street_view' => true,
            ]];
        }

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
                'cadastral_reference' => $active->cadastral_reference ?? null,
                'technical_archive' => (new ArchiveResource($this->whenLoaded('technicalArchive'))),
                'description_archive' => (new ArchiveResource($this->whenLoaded('descriptionArchive'))),
                'land_registry_archive' => (new ArchiveResource($this->whenLoaded('landRegistryArchive'))),
                'conditions_archive' => (new ArchiveResource($this->whenLoaded('conditionsArchive'))),
            ],
        );
    }
}
