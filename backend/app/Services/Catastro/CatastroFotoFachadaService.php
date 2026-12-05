<?php

namespace App\Services\Catastro;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CatastroFotoFachadaService
{
    private const ENDPOINT = 'http://ovc.catastro.meh.es/OVCServWeb/OVCWcfLibres/OVCFotoFachada.svc/RecuperarFotoFachadaGet';

    public function cacheRelativePath(int $activeId): string
    {
        return 'catastro-fachada/' . $activeId . '.jpg';
    }

    public function deleteCachedImage(int $activeId): void
    {
        Storage::disk('public')->delete($this->cacheRelativePath($activeId));
    }

    /**
     * Descarga y cachea la foto de fachada del Catastro.
     *
     * @return array{status: string, url: ?string}
     */
    public function cacheFacadePhoto(int $activeId, ?string $cadastralReference, bool $force = false): array
    {
        $reference = $this->normalizeReference($cadastralReference);
        if (!$reference) {
            return ['status' => 'missing_rc', 'url' => null];
        }

        $disk = Storage::disk('public');
        $relativePath = $this->cacheRelativePath($activeId);

        if (!$force && $disk->exists($relativePath)) {
            return ['status' => 'ok', 'url' => $disk->url($relativePath)];
        }

        $candidates = array_values(array_unique([
            $reference,
            strlen($reference) > 14 ? substr($reference, 0, 14) : $reference,
        ]));

        foreach ($candidates as $candidate) {
            $result = $this->download($candidate);
            if ($result['status'] === 'ok' && !empty($result['body'])) {
                $disk->makeDirectory('catastro-fachada');
                $disk->put($relativePath, $result['body']);

                return ['status' => 'ok', 'url' => $disk->url($relativePath)];
            }

            if ($result['status'] === 'unavailable') {
                // Empty body from Catastro = no facade for this RC.
                continue;
            }
        }

        if ($force) {
            $this->deleteCachedImage($activeId);
        }

        return ['status' => 'unavailable', 'url' => null];
    }

    /**
     * @return array{status: string, body: ?string}
     */
    private function download(string $reference): array
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders(['User-Agent' => 'ValtumActivos/1.0'])
                ->get(self::ENDPOINT, ['ReferenciaCatastral' => $reference]);
        } catch (\Throwable $e) {
            Log::warning('Catastro foto fachada request failed', [
                'reference' => $reference,
                'message' => $e->getMessage(),
            ]);

            return ['status' => 'error', 'body' => null];
        }

        if (!$response->successful()) {
            Log::warning('Catastro foto fachada HTTP error', [
                'reference' => $reference,
                'http_status' => $response->status(),
            ]);

            return ['status' => 'error', 'body' => null];
        }

        $body = $response->body();
        if ($body === '' || $body === null) {
            return ['status' => 'unavailable', 'body' => null];
        }

        $contentType = (string) $response->header('Content-Type');
        $isJpeg = str_starts_with($body, "\xFF\xD8") || str_starts_with($contentType, 'image/');
        if (!$isJpeg) {
            Log::warning('Catastro foto fachada response is not an image', [
                'reference' => $reference,
                'content_type' => $contentType,
                'length' => strlen($body),
            ]);

            return ['status' => 'error', 'body' => null];
        }

        return ['status' => 'ok', 'body' => $body];
    }

    public function normalizeReference(?string $reference): ?string
    {
        if ($reference === null) {
            return null;
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', trim($reference)) ?? '');
        // Keep first token if text like "RC finca ..."
        if (preg_match('/([0-9A-Z]{14,20})/', $normalized, $m)) {
            return $m[1];
        }

        return strlen($normalized) >= 14 ? $normalized : null;
    }
}
