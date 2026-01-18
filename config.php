// ============================================================================
// DELIVERY CALCULATOR CONFIGURATION
// ============================================================================

// Google Maps API Key
$config->deliveryApiKey = '';

// Store Address
$config->deliveryStoreAddress = '4444 Main St, Philadelphia, PA 19127';

// Distance Limits (in miles)
$config->deliveryBaseRadius = 15;      // Standard delivery radius
$config->deliveryMaxDistance = 100;    // Maximum delivery distance

// Enable logging (optional)
$config->deliveryLogging = false;

// Pricing Tiers Configuration
$config->deliveryPricingTiers = [
    [
        'min' => 0,
        'max' => 5,
        'fee' => 10,
        'description' => '0-5 miles'
    ],
    [
        'min' => 5,
        'max' => 10,
        'fee' => 15,
        'description' => '5-10 miles'
    ],
    [
        'min' => 10,
        'max' => 15,
        'fee' => 25,
        'description' => '10-15 miles'
    ],
    [
        'min' => 15,
        'max' => null,
        'baseFee' => 25,
        'perMileFee' => 2,
        'description' => 'Over 15 miles'
    ]
];