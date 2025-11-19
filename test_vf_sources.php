<?php

// Quick test script for VF sources integration
require_once __DIR__ . '/vendor/autoload.php';

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

(new Dotenv())->bootEnv(__DIR__.'/.env');

$kernel = new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
$kernel->boot();
$container = $kernel->getContainer();

// Get services
$vfService = $container->get('App\Service\VFSpecializedService');
$frenchStreamBridge = $container->get('App\Service\FrenchStreamBridgeService');

echo "=== Testing French Stream API Bridge ===\n\n";

// Test 1: API availability
echo "1. Checking French Stream API availability...\n";
$isAvailable = $frenchStreamBridge->isApiAvailable();
echo $isAvailable ? "✅ API is AVAILABLE\n\n" : "❌ API is NOT AVAILABLE\n\n";

// Test 2: Search for Deadpool
echo "2. Searching for 'Deadpool'...\n";
$searchResults = $frenchStreamBridge->search('Deadpool');
echo "Found " . count($searchResults) . " results:\n";
foreach ($searchResults as $result) {
    echo "  - " . $result['title'] . "\n";
}
echo "\n";

// Test 3: Get sources for Deadpool & Wolverine (TMDB ID: 533535)
echo "3. Getting VF sources for Deadpool & Wolverine (TMDB 533535)...\n";
$sources = $vfService->getMovieVFSources(533535);
echo "Found " . count($sources) . " sources:\n";
foreach ($sources as $source) {
    $vfBadge = $source['vf_detected'] ? '🇫🇷 VF' : '';
    echo "  - [{$source['id']}] {$source['name']} {$vfBadge} - Priority: {$source['priority']}\n";
    echo "    URL: {$source['url']}\n";
    if (isset($source['duration'])) {
        echo "    Duration: {$source['duration']}\n";
    }
    echo "\n";
}

echo "\n=== Test Complete ===\n";
