# Delivery Cost Calculator for ProcessWire

A flexible delivery cost calculator for ProcessWire CMS that uses Google Maps Distance Matrix API to calculate distances and delivery fees based on configurable pricing tiers.

## Features

- **Distance-based pricing**: Configurable pricing tiers based on distance from store
- **Google Maps integration**: Accurate distance and duration calculations using Google Maps Distance Matrix API
- **Flexible pricing structure**: Supports both fixed fees and per-mile pricing for different distance ranges
- **REST API endpoint**: JSON API for integrating with other systems
- **User-friendly interface**: Clean, responsive web interface built with Tailwind CSS
- **CSRF protection**: Secure form submissions
- **Error handling**: Comprehensive error handling and validation
- **Optional logging**: Track delivery calculations for analytics

## Requirements

- ProcessWire 3.x
- PHP 8.3 or higher
- Google Maps Distance Matrix API key
- cURL extension enabled

## Installation

### 1. Copy Files

Copy the following files to your ProcessWire installation:

```
site/
├── classes/
│   └── DeliveryCalculator.php
├── templates/
│   ├── delivery.php
│   └── api-delivery.php
└── config.php (merge configuration into your existing config)
```

### 2. Configure Google Maps API

Add your Google Maps API key to `site/config.php`:

```php
// Google Maps API Key
$config->deliveryApiKey = 'YOUR_GOOGLE_MAPS_API_KEY';

// Store Address
$config->deliveryStoreAddress = '4444 Main St, Philadelphia, PA 19127';

// Distance Limits (in miles)
$config->deliveryBaseRadius = 15;      // Standard delivery radius
$config->deliveryMaxDistance = 100;    // Maximum delivery distance

// Enable logging (optional)
$config->deliveryLogging = false;
```

### 3. Configure Pricing Tiers

Customize pricing tiers in `site/config.php`:

```php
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
```

### 4. Create Pages in ProcessWire

Create two pages in your ProcessWire admin:

#### Delivery Calculator Page
- **Template**: delivery
- **URL**: /delivery/
- **Title**: Delivery Cost Calculator
- **Summary**: Calculate delivery costs for your order

#### API Endpoint Page
- **Template**: api-delivery
- **URL**: /api/delivery/
- **Title**: Delivery API

## Usage

### Web Interface

Navigate to `/delivery/` on your site to access the calculator interface. Users can:

1. Enter their delivery address
2. Click "Calculate Delivery Cost"
3. View distance, duration, and delivery fee

### API Endpoint

The API endpoint is available at `/api/delivery/`

#### Request

```bash
curl -X POST https://yourdomain.com/api/delivery/ \
  -H "Content-Type: application/json" \
  -d '{"address":"1455 Franklin Mills Cir, Philadelphia, PA 19154"}'
```

#### Response (Success - Within Base Radius)

```json
{
  "success": true,
  "storeAddress": "4444 Main St, Philadelphia, PA 19127",
  "deliveryAddress": "1455 Franklin Mills Cir, Philadelphia, PA 19154",
  "distance": 8.7,
  "distanceText": "8.7 mi",
  "duration": 22,
  "durationText": "21 mins",
  "fee": 15,
  "feeTier": "5-10 miles",
  "additionalMiles": 0,
  "withinRadius": true,
  "baseRadius": 15,
  "maxDistance": 100
}
```

#### Response (Success - Beyond Base Radius)

```json
{
  "success": true,
  "storeAddress": "4444 Main St, Philadelphia, PA 19127",
  "deliveryAddress": "100 Main St, Somewhere, PA 19000",
  "distance": 23.5,
  "distanceText": "23.5 mi",
  "duration": 42,
  "durationText": "41 mins",
  "fee": 43,
  "feeTier": "Over 15 miles (+9 miles)",
  "additionalMiles": 9,
  "withinRadius": false,
  "baseRadius": 15,
  "maxDistance": 100
}
```

#### Response (Error - Exceeds Maximum Distance)

```json
{
  "success": false,
  "error": "Delivery distance (120.5 miles) exceeds maximum delivery range of 100 miles",
  "distance": 120.5,
  "maxDistance": 100,
  "exceedsLimit": true
}
```

#### Response (Error - Invalid Address)

```json
{
  "success": false,
  "error": "Route not found: NOT_FOUND"
}
```

### Programmatic Usage

You can also use the calculator directly in your PHP code:

```php
// Load the class
require_once(wire('config')->paths->site . 'classes/DeliveryCalculator.php');

// Create calculator instance
$calculator = new DeliveryCalculator();

// Calculate delivery cost
$result = $calculator->calculate('1455 Franklin Mills Cir, Philadelphia, PA 19154');

// Check result
if ($result['success']) {
    echo "Distance: " . $result['distance'] . " miles\n";
    echo "Delivery Fee: $" . $result['fee'] . "\n";
    echo "Estimated Time: " . $result['durationText'] . "\n";
} else {
    echo "Error: " . $result['error'] . "\n";
}

// Get pricing tiers
$tiers = $calculator->getPricingTiers();

// Get configuration
$config = $calculator->getConfig();
```

## Pricing Structure

The default pricing structure is:

| Distance | Fee |
|----------|-----|
| 0-5 miles | $10 |
| 5-10 miles | $15 |
| 10-15 miles | $25 |
| Over 15 miles | $25 + $2/mile (for each mile over 15) |
| Over 100 miles | Not Available |

### Example Calculations:

- **3 miles**: $10 (fixed fee for 0-5 miles)
- **8 miles**: $15 (fixed fee for 5-10 miles)
- **12 miles**: $25 (fixed fee for 10-15 miles)
- **20 miles**: $35 ($25 base + 5 additional miles × $2 = $25 + $10)
- **30 miles**: $55 ($25 base + 15 additional miles × $2 = $25 + $30)

## Configuration Options

### Core Settings

- `deliveryApiKey`: Your Google Maps Distance Matrix API key (required)
- `deliveryStoreAddress`: Your store's full address (required)
- `deliveryBaseRadius`: Standard delivery radius in miles (default: 15)
- `deliveryMaxDistance`: Maximum delivery distance in miles (default: 100)
- `deliveryLogging`: Enable calculation logging (default: false)

### Pricing Tiers

Each pricing tier can have:

**Fixed Fee Tier:**
```php
[
    'min' => 0,           // Minimum distance (miles)
    'max' => 5,           // Maximum distance (miles)
    'fee' => 10,          // Fixed delivery fee ($)
    'description' => '0-5 miles'
]
```

**Variable Fee Tier:**
```php
[
    'min' => 15,          // Minimum distance (miles)
    'max' => null,        // null = no upper limit
    'baseFee' => 25,      // Base fee ($)
    'perMileFee' => 2,    // Fee per additional mile ($)
    'description' => 'Over 15 miles'
]
```

## Google Maps API Setup

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select existing one
3. Enable "Distance Matrix API"
4. Create credentials (API key)
5. Restrict the API key to Distance Matrix API (recommended)
6. Add your domain to the HTTP referrer restrictions (optional but recommended)

### API Key Restrictions (Recommended)

- **Application restrictions**: HTTP referrers
  - Add your domain: `yourdomain.com/*`
- **API restrictions**: Restrict to "Distance Matrix API"

## Security

- CSRF tokens are automatically generated and validated for form submissions
- Input sanitization using ProcessWire's built-in sanitizer
- API endpoint validates request method (POST only)
- CORS headers are properly set for API endpoint
- Error messages don't expose sensitive information

## Logging

Enable logging to track delivery calculations:

```php
$config->deliveryLogging = true;
```

Logs are saved to: `site/assets/logs/delivery-calculator.txt`

Error logs: `site/assets/logs/delivery-calculator-errors.txt`

## Customization

### Modify the User Interface

Edit `templates/delivery.php` to customize:
- Form layout and styling
- Result display format
- Fee structure table presentation
- Page header and descriptions

### Modify API Response

Edit `templates/api-delivery.php` to:
- Add custom response fields
- Implement additional validation
- Add authentication
- Customize error messages

### Extend Calculator Class

You can extend the `DeliveryCalculator` class to add features:

```php
class CustomDeliveryCalculator extends DeliveryCalculator {
    public function calculateWithTax($address, $taxRate = 0.06) {
        $result = parent::calculate($address);
        if ($result['success']) {
            $result['tax'] = $result['fee'] * $taxRate;
            $result['totalWithTax'] = $result['fee'] + $result['tax'];
        }
        return $result;
    }
}
```

## Troubleshooting

### "Google Maps API key not configured"
- Verify API key is set in config.php
- Check API key is valid in Google Cloud Console

### "Route not found" errors
- Verify addresses are complete and valid
- Check if the destination address exists
- Ensure Google Maps API key has Distance Matrix API enabled

### Calculator not loading
- Check that DeliveryCalculator.php is in site/classes/
- Verify file permissions
- Check PHP error logs

### CORS errors with API
- Verify CORS headers in api-delivery.php
- Check if your domain is properly configured
- Test API endpoint with curl first

## License

This project is released under the MIT License. You are free to use, modify, and distribute this software.

## Credits

Developed for ProcessWire CMS
Uses Google Maps Distance Matrix API
Built with Tailwind CSS

## Support

For issues, questions, or contributions, please contact the developer or create an issue in your repository.

---

**Author:** Maxim Alex
**Version**: 1.0.0  
**Last Updated**: January 2026  
**Compatibility**: ProcessWire 3.x
