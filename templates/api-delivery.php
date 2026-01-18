<?php namespace ProcessWire;

/**
 * Delivery Calculator API Endpoint
 * Template: api-delivery
 * URL: /api/delivery/
 * 
 * POST Request:
 * {
 *   "address": "1455 Franklin Mills Cir, Philadelphia, PA 19154"
 * }
 * 
 * Example 1 (Within Base Radius):
 * curl -X POST https://demo.com/api/delivery/ \
 *   -H "Content-Type: application/json" \
 *   -d '{"address":"1455 Franklin Mills Cir, Philadelphia, PA 19154"}'
 * 
 * Example 2 (Beyond Base Radius):
 * curl -X POST https://demo.com/api/delivery/ \
 *   -H "Content-Type: application/json" \
 *   -d '{"address":"1600 JFK Blvd, Philadelphia, PA"}'
 * 
 * Response Example (Within Base Radius):
 * {
 *   "success": true,
 *   "storeAddress": "4444 Main St, Philadelphia, PA 19127",
 *   "deliveryAddress": "1455 Franklin Mills Cir, Philadelphia, PA 19154",
 *   "distance": 8.7,
 *   "distanceText": "8.7 mi",
 *   "duration": 22,
 *   "durationText": "21 mins",
 *   "fee": 15,
 *   "feeTier": "5-10 miles",
 *   "additionalMiles": 0,
 *   "withinRadius": true,
 *   "baseRadius": 15,
 *   "maxDistance": 100
 * }
 * 
 * Response Example (Beyond Base Radius):
 * {
 *   "success": true,
 *   "storeAddress": "4444 Main St, Philadelphia, PA 19127",
 *   "deliveryAddress": "1600 JFK Blvd, Philadelphia, PA",
 *   "distance": 23.5,
 *   "distanceText": "23.5 mi",
 *   "duration": 42,
 *   "durationText": "41 mins",
 *   "fee": 43,
 *   "feeTier": "Over 15 miles (+9 miles)",
 *   "additionalMiles": 9,
 *   "withinRadius": false,
 *   "baseRadius": 15,
 *   "maxDistance": 100
 * }
 * 
 * Response Example (Error):
 * {
 *   "success": false,
 *   "error": "Address is outside delivery zone"
 * }
 */

// Set JSON header
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests for calculations
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Use POST.'
    ]);
    exit;
}

// Get ProcessWire API variables
$config = wire('config');
$sanitizer = wire('sanitizer');
$log = wire('log');

// Load DeliveryCalculator class
require_once(wire('config')->paths->site . 'classes/DeliveryCalculator.php');

try {
    // Get input data
    $input_raw = file_get_contents('php://input');
    $data = json_decode($input_raw, true);
    
    // Validate input
    if (!isset($data['address']) || empty(trim($data['address']))) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Delivery address is required'
        ]);
        exit;
    }
    
    $address = $sanitizer->text($data['address']);
    
    // Create calculator and calculate
    $calculator = new DeliveryCalculator();
    $result = $calculator->calculate($address);
    
    // Log the calculation (optional)
    if ($config->deliveryLogging) {
        $log->save('delivery-calculator', json_encode([
            'timestamp' => date('Y-m-d H:i:s'),
            'address' => $address,
            'result' => $result
        ]));
    }
    
    // Return result
    http_response_code($result['success'] ? 200 : 400);
    echo json_encode($result);
    
} catch (Exception $e) {
    // Handle errors
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
    
    // Log error
    $log->save('delivery-calculator-errors', $e->getMessage());
}
