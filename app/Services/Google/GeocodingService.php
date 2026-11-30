<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodingService
{
    public function geocode(string $address): ?array
    {
        $apiKey = config('services.google_maps.api_key');
        if (!$apiKey || trim($address) === '') {
            return null;
        }

        $response = Http::timeout(15)->get('https://maps.googleapis.com/maps/api/geocode/json', [
            'address' => $address,
            'key' => $apiKey,
            'region' => config('services.google_maps.geocode_region', 'es'),
        ]);

        if (!$response->successful()) {
            Log::warning('Geocoding HTTP error', ['address' => $address, 'status' => $response->status()]);
            return null;
        }

        $data = $response->json();
        if (($data['status'] ?? '') !== 'OK' || empty($data['results'][0]['geometry']['location'])) {
            Log::info('Geocoding sin resultado', ['address' => $address, 'status' => $data['status'] ?? null]);
            return null;
        }

        $location = $data['results'][0]['geometry']['location'];

        return [
            'lat' => (string) $location['lat'],
            'lng' => (string) $location['lng'],
        ];
    }
}
