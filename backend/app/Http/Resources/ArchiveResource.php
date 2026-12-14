<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ArchiveResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'name' => $this->name,
            'path' => $this->publicDocumentPath(),
            'path_pdf' => Storage::disk('public')->path($this->path),
        ];
    }

    /**
     * Relative URL for the frontend nginx /documents symlink (or absolute external URL).
     */
    private function publicDocumentPath(): string
    {
        $path = $this->path ?? '';
        if ($path === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if (strpos($path, '/documents/') === 0) {
            return $path;
        }

        // Strip accidental API prefix from legacy Storage::url() values stored in path.
        if (preg_match('#/documents/(.+)$#', $path, $matches)) {
            return '/documents/' . ltrim($matches[1], '/');
        }

        return '/documents/' . ltrim($path, '/');
    }
}