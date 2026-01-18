<?php namespace ProcessWire;

/**
 * Delivery Calculator for ProcessWire
 * 
 * Usage:
 * $calculator = new DeliveryCalculator();
 * $result = $calculator->calculate($address);
 */

class DeliveryCalculator {
    
    private $apiKey;
    private $storeAddress;
    private $baseRadius;
    private $maxDistance;
    private $pricingTiers;
    
    public function __construct() {
        // Get configuration from ProcessWire config
        $config = wire('config');
        
        $this->apiKey = $config->deliveryApiKey ?? '';
        $this->storeAddress = $config->deliveryStoreAddress ?? '4444 Main St, Philadelphia, PA 19127';
        $this->baseRadius = (int)($config->deliveryBaseRadius ?? 15);
        $this->maxDistance = (int)($config->deliveryMaxDistance ?? 100);
        
        // Pricing tiers configuration
        $this->pricingTiers = $config->deliveryPricingTiers ?? [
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
    }
    
    /**
     * Calculate delivery cost for given address
     */
    public function calculate($address) {
        if (empty($address)) {
            return [
                'success' => false,
                'error' => 'Address is required'
            ];
        }
        
        try {
            $distanceInfo = $this->getDistanceFromGoogleMaps($address);
            
            // Check if exceeds maximum distance
            if ($distanceInfo['distance'] > $this->maxDistance) {
                return [
                    'success' => false,
                    'error' => "Delivery distance ({$distanceInfo['distance']} miles) exceeds maximum delivery range of {$this->maxDistance} miles",
                    'distance' => $distanceInfo['distance'],
                    'maxDistance' => $this->maxDistance,
                    'exceedsLimit' => true
                ];
            }
            
            $feeInfo = $this->calculateFee($distanceInfo['distance']);
            
            return [
                'success' => true,
                'storeAddress' => $this->storeAddress,
                'deliveryAddress' => $address,
                'distance' => $distanceInfo['distance'],
                'distanceText' => $distanceInfo['distanceText'],
                'duration' => $distanceInfo['duration'],
                'durationText' => $distanceInfo['durationText'],
                'fee' => $feeInfo['fee'],
                'feeTier' => $feeInfo['tier'],
                'additionalMiles' => $feeInfo['additionalMiles'],
                'withinRadius' => $distanceInfo['distance'] <= $this->baseRadius,
                'baseRadius' => $this->baseRadius,
                'maxDistance' => $this->maxDistance
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get distance from Google Maps API
     */
    private function getDistanceFromGoogleMaps($destination) {
        if (empty($this->apiKey)) {
            throw new \Exception('Google Maps API key not configured');
        }
        
        $url = "https://maps.googleapis.com/maps/api/distancematrix/json?units=imperial&origins=" 
               . urlencode($this->storeAddress) 
               . "&destinations=" . urlencode($destination) 
               . "&key=" . $this->apiKey;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new \Exception("cURL Error: {$error}");
        }
        
        curl_close($ch);
        $data = json_decode($response, true);
        
        if ($data['status'] !== 'OK') {
            throw new \Exception("Google Maps API Error: " . $data['status']);
        }
        
        if ($data['rows'][0]['elements'][0]['status'] !== 'OK') {
            throw new \Exception("Route not found: " . $data['rows'][0]['elements'][0]['status']);
        }
        
        $element = $data['rows'][0]['elements'][0];
        
        return [
            'distance' => round($element['distance']['value'] / 1609.34, 1),
            'duration' => ceil($element['duration']['value'] / 60),
            'distanceText' => $element['distance']['text'],
            'durationText' => $element['duration']['text']
        ];
    }
    
    /**
     * Calculate fee based on distance
     */
    private function calculateFee($distance) {
        foreach ($this->pricingTiers as $tier) {
            $min = $tier['min'];
            $max = $tier['max'] ?? null;
            
            // Check if this is the variable rate tier (over 15 miles)
            if (isset($tier['perMileFee'])) {
                if ($distance > $min) {
                    $additionalMiles = ceil($distance - $min);
                    $fee = $tier['baseFee'] + ($additionalMiles * $tier['perMileFee']);
                    
                    return [
                        'fee' => $fee,
                        'tier' => $tier['description'] . " (+{$additionalMiles} miles)",
                        'additionalMiles' => $additionalMiles
                    ];
                }
            } else {
                // Fixed rate tier
                if ($distance > $min && ($max === null || $distance <= $max)) {
                    return [
                        'fee' => $tier['fee'],
                        'tier' => $tier['description'],
                        'additionalMiles' => 0
                    ];
                }
            }
        }
        
        return [
            'fee' => 0,
            'tier' => 'Unknown',
            'additionalMiles' => 0
        ];
    }
    
    /**
     * Get pricing tiers for display
     */
    public function getPricingTiers() {
        return $this->pricingTiers;
    }
    
    /**
     * Get configuration
     */
    public function getConfig() {
        return [
            'storeAddress' => $this->storeAddress,
            'baseRadius' => $this->baseRadius,
            'maxDistance' => $this->maxDistance,
            'pricingTiers' => $this->pricingTiers
        ];
    }
}
