<?php
/**
 * Google Reviews Proxy Server
 * 
 * This PHP script acts as a proxy to fetch Google Reviews from the Places API
 * It's needed because direct API calls from the browser are blocked by CORS
 * 
 * SETUP INSTRUCTIONS:
 * 1. Get your Google Place ID from: https://developers.google.com/maps/documentation/places/web-service/place-id
 * 2. Get your API Key from: https://console.cloud.google.com/google/maps-apis
 * 3. Replace YOUR_API_KEY and YOUR_PLACE_ID below
 * 4. Enable Places API in your Google Cloud Console
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Configuration
$API_KEY = 'AIzaSyCKX9zla0sONICgJiQZ0EWSl-Ta3cDNTGU'; // Your Google Maps API key
$PLACE_ID = 'ChIJR7eChCrjBzsRGWHld8ppwOk'; // Your Google Place ID

// Get place ID from query parameter if provided
$placeId = isset($_GET['placeId']) ? $_GET['placeId'] : $PLACE_ID;

if (empty($placeId) || $placeId === 'YOUR_PLACE_ID') {
    echo json_encode(['error' => 'Place ID not configured']);
    exit;
}

if (empty($API_KEY) || $API_KEY === 'YOUR_API_KEY') {
    echo json_encode(['error' => 'API key not configured']);
    exit;
}

// Google Places API endpoint (using traditional Places API)
// Make sure "Places API" (not "Places API (New)") is enabled in Google Cloud Console
$url = "https://maps.googleapis.com/maps/api/place/details/json?place_id=" . urlencode($placeId) . "&fields=rating,user_ratings_total,reviews&key=" . urlencode($API_KEY);

// Initialize cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// Note: SSL verification disabled for local development (WAMP/XAMPP)
// For production, set CURLOPT_SSL_VERIFYPEER to true and configure proper SSL certificates
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

// Execute request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Handle cURL errors
if ($curlError) {
    echo json_encode([
        'status' => 'ERROR',
        'error' => 'cURL Error: ' . $curlError,
        'httpCode' => $httpCode
    ]);
    exit;
}

// Handle case where cURL fails completely (code 0)
if ($httpCode === 0) {
    // Try alternative method using file_get_contents
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 30,
            'ignore_errors' => true
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        echo json_encode([
            'status' => 'ERROR',
            'error' => 'Failed to fetch data. Please check if PHP cURL is enabled and Places API is enabled in Google Cloud Console.',
            'hint' => 'Make sure "Places API" (not "Places API New") is enabled'
        ]);
        exit;
    }
    
    $httpCode = 200;
}

// Handle HTTP errors
if ($httpCode !== 200) {
    echo json_encode([
        'status' => 'ERROR',
        'error' => 'HTTP Error: ' . $httpCode,
        'response' => substr($response, 0, 500) // Limit response length
    ]);
    exit;
}

// Parse and return the response
$data = json_decode($response, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'status' => 'ERROR',
        'error' => 'Invalid JSON response: ' . json_last_error_msg()
    ]);
    exit;
}

// Return the API response
echo $response;
?>

