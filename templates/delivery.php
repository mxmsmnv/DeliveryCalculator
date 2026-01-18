<?php namespace ProcessWire;

/**
 * Template: delivery.php
 * Delivery Cost Calculator Page
 * 
 * Page URL: /delivery/
 */

// Get ProcessWire API variables
$config = wire('config');
$page = wire('page');
$session = wire('session');

// Load DeliveryCalculator class for config display
require_once(wire('config')->paths->site . 'classes/DeliveryCalculator.php');
$calculator = new DeliveryCalculator();
$calculatorConfig = $calculator->getConfig();
$pricingTiers = $calculator->getPricingTiers();

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page->title ?> | <?= $config->httpHost ?></title>
    <meta name="description" content="<?= $page->summary ?>">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-2"><?= $page->title ?></h1>
            <?php if ($page->summary): ?>
                <p class="text-gray-600 mb-4"><?= $page->summary ?></p>
            <?php endif; ?>
            <p class="text-sm text-gray-500">
                <strong>Store Location:</strong> <?= $calculatorConfig['storeAddress'] ?> | 
                <strong>Delivery Radius:</strong> <?= $calculatorConfig['baseRadius'] ?> miles (max <?= $calculatorConfig['maxDistance'] ?> miles)
            </p>
        </div>

        <!-- Calculator Form -->
        <div class="mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b-2 border-gray-200">Calculate Delivery Cost</h2>
            
            <form id="calculatorForm">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= $session->CSRF->getTokenName() ?>">
                <input type="hidden" name="csrf_value" value="<?= $session->CSRF->getTokenValue() ?>">
                
                <div class="mb-4">
                    <label for="address" class="block text-sm font-semibold text-gray-700 mb-2">
                        Delivery Address <span class="text-red-600">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="address" 
                        name="address" 
                        placeholder="Enter delivery address (e.g., 123 Main St, City, PA 12345)"
                        class="w-full px-4 py-2 border border-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        required
                    >
                    <p class="text-xs text-gray-500 mt-1">Enter complete address including city, state and ZIP code</p>
                </div>

                <button 
                    type="submit" 
                    id="submitBtn"
                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    Calculate Delivery Cost
                </button>
            </form>
        </div>

        <!-- Loading State -->
        <div id="loading" class="hidden mb-8">
            <div class="border border-blue-300 bg-blue-50 px-4 py-3">
                <p class="text-blue-800 font-medium">Calculating delivery cost...</p>
            </div>
        </div>

        <!-- Error State -->
        <div id="error" class="hidden mb-8">
            <div class="border border-red-300 bg-red-50 px-4 py-3">
                <p class="text-red-800">
                    <strong>Error:</strong> <span id="error_message"></span>
                </p>
            </div>
        </div>

        <!-- Results -->
        <div id="result" class="hidden mb-8"></div>

        <!-- Fee Structure Table -->
        <div class="border-t-2 border-gray-200 pt-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Fee Structure</h2>
            
            <table class="w-full border border-gray-300">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left font-semibold text-gray-700 border-b border-gray-300">Distance</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 border-b border-gray-300">Fee</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pricingTiers as $index => $tier): ?>
                        <tr class="<?= $index < count($pricingTiers) - 1 ? 'border-b border-gray-300' : '' ?>">
                            <td class="px-4 py-3 text-gray-900"><?= $tier['description'] ?></td>
                            <td class="px-4 py-3 text-right text-gray-900">
                                <?php if (isset($tier['perMileFee'])): ?>
                                    <strong>$<?= $tier['baseFee'] ?></strong> + <strong>$<?= $tier['perMileFee'] ?></strong>/mile
                                <?php else: ?>
                                    <strong>$<?= $tier['fee'] ?></strong>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="px-4 py-3 text-gray-900">Over <?= $calculatorConfig['maxDistance'] ?> miles</td>
                        <td class="px-4 py-3 text-right text-red-600"><strong>Not Available</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const apiEndpoint = '<?= wire("config")->urls->root ?>api/delivery/';
        
        document.getElementById('calculatorForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const address = document.getElementById('address').value;
            const loadingEl = document.getElementById('loading');
            const errorEl = document.getElementById('error');
            const resultEl = document.getElementById('result');
            const submitBtn = document.getElementById('submitBtn');
            
            // Hide previous results
            loadingEl.classList.add('hidden');
            errorEl.classList.add('hidden');
            resultEl.classList.add('hidden');
            
            // Show loading
            loadingEl.classList.remove('hidden');
            submitBtn.disabled = true;
            
            try {
                const response = await fetch(apiEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ address: address })
                });
                
                const data = await response.json();
                
                loadingEl.classList.add('hidden');
                
                if (data.success) {
                    displayResult(data);
                } else {
                    displayError(data.error || 'Failed to calculate delivery cost');
                }
                
            } catch (error) {
                loadingEl.classList.add('hidden');
                displayError('Network error: ' + error.message);
                console.error('Error:', error);
            } finally {
                submitBtn.disabled = false;
            }
        });
        
        function displayResult(data) {
            const resultEl = document.getElementById('result');
            resultEl.classList.remove('hidden');
            
            const withinRadiusNotice = !data.withinRadius ? `
                <tr class="border-b border-gray-300">
                    <td colspan="2" class="px-4 py-3 bg-yellow-50">
                        <p class="text-yellow-800">
                            <strong>Notice:</strong> Address is outside standard delivery radius. 
                            Additional fee of $${(data.additionalMiles * 2).toFixed(2)} applies (${data.additionalMiles} extra miles × $2/mile).
                        </p>
                    </td>
                </tr>
            ` : '';
            
            resultEl.innerHTML = `
                <div>
                    <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b-2 border-gray-200">Delivery Cost Calculated</h2>
                    
                    <table class="w-full border border-gray-300 mb-6">
                        <tbody>
                            <tr class="border-b border-gray-300">
                                <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700 w-1/3">Delivery Address</td>
                                <td class="px-4 py-3 text-gray-900">${document.getElementById('address').value}</td>
                            </tr>
                            <tr class="border-b border-gray-300">
                                <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">Distance</td>
                                <td class="px-4 py-3 text-gray-900">${data.distanceText}</td>
                            </tr>
                            <tr class="border-b border-gray-300">
                                <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">Estimated Time</td>
                                <td class="px-4 py-3 text-gray-900">${data.durationText}</td>
                            </tr>
                            <tr class="border-b border-gray-300">
                                <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">Within Standard Radius</td>
                                <td class="px-4 py-3 text-gray-900">${data.withinRadius ? 'Yes (within ' + data.baseRadius + ' miles)' : 'No (beyond ' + data.baseRadius + ' miles)'}</td>
                            </tr>
                            ${withinRadiusNotice}
                            <tr class="border-b border-gray-300">
                                <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700">Fee Tier</td>
                                <td class="px-4 py-3 text-gray-900">${data.feeTier}</td>
                            </tr>
                            <tr class="bg-gray-100">
                                <td class="px-4 py-3 font-bold text-gray-900">Total Delivery Fee</td>
                                <td class="px-4 py-3 font-bold text-blue-600 text-lg">$${data.fee}.00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            `;
        }
        
        function displayError(message) {
            const errorEl = document.getElementById('error');
            document.getElementById('error_message').textContent = message;
            errorEl.classList.remove('hidden');
        }
    </script>
</body>
</html>