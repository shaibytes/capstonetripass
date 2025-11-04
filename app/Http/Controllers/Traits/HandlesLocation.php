<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

trait HandlesLocation
{
    // haversineDistance and calculateFare methods remain the same...
    private function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    { /* ... unchanged ... */
         $earthRadius = 6371; $dLat = deg2rad($lat2 - $lat1); $dLng = deg2rad($lng2 - $lng1); $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2); $c = 2 * atan2(sqrt($a), sqrt(1 - $a)); return $earthRadius * $c;
     }
    private function calculateFare(float $distanceInKm): float
    { /* ... unchanged ... */
         $baseFare = 15.00; $perKmRate = 5.00; $fare = $baseFare + ($distanceInKm * $perKmRate); return max($baseFare, $fare);
     }

    // isLocationInCantilan method remains the same (it's working)...
    private function isLocationInCantilan(float $lat, float $lng): bool
    { /* ... unchanged ... */
        $apiKey = env('GEOAPIFY_API_KEY'); if (!$apiKey) { Log::error('Geoapify API Key is not set in .env'); return false; } $url = "https://api.geoapify.com/v1/geocode/reverse"; Log::debug('Checking Cantilan location (Reverse Geocode - No Type Filter):', [ /* ... */ ]); try { $response = Http::timeout(5)->get($url, [ 'lat' => $lat, 'lon' => $lng, 'apiKey' => $apiKey, 'lang' => 'en', ]); Log::debug('Geoapify Cantilan Check Response:', [ 'status' => $response->status(), 'body' => $response->body() ]); if (!$response->successful()) { Log::error('Geoapify API request failed for Cantilan check', ['status' => $response->status(), 'body' => $response->body()]); return false; } $data = $response->json(); if (empty($data['features'])) { Log::warning('Geoapify Cantilan Check: No features found in response.'); return false; } $properties = $data['features'][0]['properties'] ?? null; if (!$properties) { Log::warning('Geoapify Cantilan Check: No properties found in the first feature.'); return false; } $province = $properties['state'] ?? null; $municipality = $properties['municipality'] ?? null; $city = $properties['city'] ?? null; $county = $properties['county'] ?? null; $stateDistrict = $properties['state_district'] ?? null; $suburb = $properties['suburb'] ?? null; Log::debug('Geoapify Cantilan Check - Extracted Location Parts:', [ /* ... */ ]); if (!$province || stripos($province, 'Surigao del Sur') === false) { Log::warning('Geoapify Cantilan Check: FAILED - Province is not Surigao del Sur.', ['found_province' => $province]); return false; } $locationName = $city ?: $municipality ?: $county ?: $stateDistrict; if ($locationName && stripos($locationName, 'Cantilan') !== false) { Log::info('Geoapify Cantilan Check: SUCCESS - Found Cantilan match in city/municipality/county/state_district field.'); return true; } $possibleBarangayName = $suburb ?: null; if ($possibleBarangayName && $locationName && stripos($locationName, 'Cantilan') !== false) { Log::info('Geoapify Cantilan Check: SUCCESS - Found Barangay/lower level within Cantilan.', [ /* ... */ ]); return true; } Log::warning('Geoapify Cantilan Check: FAILED - Location did not match Cantilan criteria.', [ /* ... */ ]); return false; } catch (\Exception $e) { Log::error('Exception during Geoapify API call for Cantilan', [ 'message' => $e->getMessage() ]); return false; }
     }


    /**
     * Uses Geoapify REVERSE GEOCODING API (no type filter) to check if coordinates are within CARCANMADCARLAN area.
     * NOW CHECKS MULTIPLE FIELDS FOR A MATCH.
     */
    private function isLocationInCarcanmadcarlan(float $lat, float $lng): bool
    {
        $apiKey = env('GEOAPIFY_API_KEY');
        if (!$apiKey) { /* ... error handling ... */
             Log::error('Geoapify API Key is not set in .env');
             return false;
         }
        $url = "https://api.geoapify.com/v1/geocode/reverse";
        $carcanmadcarlanTowns = ['carrascal', 'cantilan', 'madrid', 'carmen', 'lanuza'];

        Log::debug('Checking CARCANMADCARLAN location (Reverse Geocode - No Type Filter):', ['latitude' => $lat, 'longitude' => $lng]);

        try {
            $response = Http::timeout(5)->get($url, [
                'lat' => $lat,
                'lon' => $lng,
                'apiKey' => $apiKey,
                // 'type' => 'city', // No type filter
                'lang' => 'en',
            ]);

            Log::debug('Geoapify CARCANMADCARLAN Check Response:', ['status' => $response->status(), 'body' => $response->body()]);

            if (!$response->successful()) { /* ... error handling ... */
                 Log::error('Geoapify API request failed for CARCANMADCARLAN check', ['status' => $response->status(), 'body' => $response->body()]);
                 return false;
             }
            $data = $response->json();
            if (empty($data['features'])) return false;
            $properties = $data['features'][0]['properties'] ?? null;
            if (!$properties) return false;

            // --- FIX: Check multiple fields ---
            $fieldsToCheck = [
                $properties['city'] ?? null,
                $properties['municipality'] ?? null,
                $properties['county'] ?? null,
                $properties['state_district'] ?? null,
            ];
            // --- End FIX ---

            Log::debug('Geoapify CARCANMADCARLAN Check - Extracted Fields:', [
                'city' => $fieldsToCheck[0],
                'municipality' => $fieldsToCheck[1],
                'county' => $fieldsToCheck[2],
                'state_district' => $fieldsToCheck[3]
             ]);

             // --- FIX: Iterate through extracted fields and check each against the town list ---
            foreach ($fieldsToCheck as $locationName) {
                if ($locationName) { // Only check if the field has a value
                    foreach ($carcanmadcarlanTowns as $town) {
                        if (stripos($locationName, $town) !== false) {
                            Log::info('Geoapify CARCANMADCARLAN Check: SUCCESS - Found match.', ['match' => $town, 'found_in' => $locationName]);
                            return true; // Found a match in one of the fields
                        }
                    }
                }
            }
             // --- End FIX ---

            // If loops finish without finding a match
            Log::warning('Geoapify CARCANMADCARLAN Check: FAILED - No matching town found in relevant fields.', ['fields_checked' => $fieldsToCheck]);
            return false;

        } catch (\Exception $e) { /* ... exception handling ... */
             Log::error('Exception during Geoapify API call for CARCANMADCARLAN', ['message' => $e->getMessage()]);
             return false;
        }
    }
}