<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Distance;

class DistanceController extends Controller
{
    public function index()
    {
        return view('distance');
    }

    private function parseLocation($input)
    {
        // Check if it's a URL
        if (filter_var($input, FILTER_VALIDATE_URL)) {
            $parsedUrl = parse_url($input);

            // Handle Google Maps short links (goo.gl)
            if (strpos($input, 'goo.gl') !== false || strpos($input, 'maps.app.goo.gl') !== false) {
                try {
                    // Follow redirect to get the actual URL
                    $response = Http::timeout(10)->get($input);
                    if ($response->successful()) {
                        $finalUrl = $response->effectiveUri();
                        if ($finalUrl) {
                            $input = (string) $finalUrl;
                            $parsedUrl = parse_url($input);
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to resolve short URL: ' . $e->getMessage());
                    // Continue with original input
                }
            }

            // Check for Google Maps place URL with @lat,lng
            if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $input, $matches)) {
                return $matches[1] . ',' . $matches[2]; // return as lat,lng
            }

            // Check for Google Maps search URL with /search/lat,lng
            if (preg_match('/\/search\/(-?\d+\.\d+)[,\s+](-?\d+\.\d+)/', $input, $matches)) {
                return $matches[1] . ',' . $matches[2]; // return as lat,lng
            }

            // Check for query parameter 'q' with lat,lng
            if (isset($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);
                if (isset($queryParams['q'])) {
                    $q = $queryParams['q'];
                    // Match lat,lng pattern
                    if (preg_match('/^(-?\d+\.\d+),\s*(-?\d+\.\d+)$/', $q, $matches)) {
                        return $matches[1] . ',' . $matches[2]; // return as lat,lng
                    }
                }
            }

            // For other URLs, try to extract from data parameter (Google Maps format)
            if (isset($parsedUrl['query']) && strpos($parsedUrl['query'], '!3d') !== false) {
                // Parse Google Maps data parameters
                $query = $parsedUrl['query'];
                if (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $query, $matches)) {
                    return $matches[1] . ',' . $matches[2];
                }
            }
        }

        // Check if input is already coordinates
        if (preg_match('/^(-?\d+\.\d+),\s*(-?\d+\.\d+)$/', $input, $matches)) {
            return $matches[1] . ',' . $matches[2];
        }

        // Otherwise, treat as address
        return $input;
    }

    private function extractCoordinates($input)
    {
        $parsed = $this->parseLocation($input);
        // If parsed is different from input and looks like coordinates, return it
        if ($parsed !== $input && preg_match('/^(-?\d+\.\d+),(-?\d+\.\d+)$/', $parsed, $matches)) {
            return ['lat' => $matches[1], 'lng' => $matches[2]];
        }
        return null;
    }

    public function calculate(Request $request)
    {
        $request->validate([
            'address1' => 'required|string',
            'address2' => 'required|string',
        ]);

        $address1 = $request->input('address1');
        $address2 = $request->input('address2');

        $origin = $this->parseLocation($address1);
        $destination = $this->parseLocation($address2);

        // Extract coordinates for display
        $coords1 = $this->extractCoordinates($address1);
        $coords2 = $this->extractCoordinates($address2);

        $apiKey = config('services.google_maps.api_key');

        Log::info('Using API Key', ['key' => $apiKey]);

        $response = Http::get('https://maps.googleapis.com/maps/api/distancematrix/json', [
            'origins' => $origin,
            'destinations' => $destination,
            'key' => $apiKey,
            'units' => 'metric',
        ]);

        $data = $response->json();

        Log::info('Google Maps API Response', ['data' => $data, 'origin' => $origin, 'destination' => $destination]);

        if ($data['status'] === 'OK' && isset($data['rows'][0]['elements'][0]['status']) && $data['rows'][0]['elements'][0]['status'] === 'OK') {
            $distanceText = $data['rows'][0]['elements'][0]['distance']['text'];
            $distanceM = $data['rows'][0]['elements'][0]['distance']['value']; // in meters
            $distanceKm = $distanceM / 1000; // convert to km

            Log::info('Distance calculated successfully', ['distanceText' => $distanceText, 'distanceM' => $distanceM, 'distanceKm' => $distanceKm]);

            // Save to database
            Distance::create([
                'address1' => $address1,
                'address2' => $address2,
                'distance_m' => $distanceM,
            ]);

            $distance = $distanceText;
        } else {
            Log::error('Failed to calculate distance', [
                'status' => $data['status'] ?? 'unknown',
                'element_status' => $data['rows'][0]['elements'][0]['status'] ?? 'unknown',
                'error_message' => $data['error_message'] ?? 'none',
                'origin' => $origin,
                'destination' => $destination
            ]);
            $distance = 'Unable to calculate distance. Please check the addresses or links.';
            $distanceM = null;
            $distanceKm = null;
        }

        return view('distance', [
            'distance' => $distance,
            'distanceM' => $distanceM,
            'distanceKm' => $distanceKm,
            'address1' => $address1,
            'address2' => $address2,
            'coords1' => $coords1,
            'coords2' => $coords2,
        ]);
    }
}