<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class LanguageDetectionService
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    /**
     * Test multiple sources and detect which ones have French audio
     * Returns sources ordered by VF availability (VF first)
     */
    public function detectVFSources(array $sources, string $mediaType = 'movie', ?int $season = null, ?int $episode = null): array
    {
        $vfSources = [];
        $nonVfSources = [];

        foreach ($sources as $source) {
            // Get VF priority for this source (based on known VF availability)
            $vfPriority = $this->getSourceVFPriority($source['id']);
            
            // Check if source URL contains French language indicators
            $hasFrenchIndicator = $this->hasFrenchIndicator($source['url']);
            
            // Check source name for French indicators
            $nameHasFrench = stripos($source['name'], 'fr') !== false || 
                           stripos($source['name'], 'vf') !== false ||
                           stripos($source['name'], '🇫🇷') !== false;

            // Sources with high VF priority or French indicators are considered VF
            // VidSrc V2, VidSrc.to, SuperEmbed, and 2Embed are known to often have VF
            if ($vfPriority >= 3 || $hasFrenchIndicator || $nameHasFrench) {
                // Mark as VF detected (we assume these sources can have VF)
                $source['vf_detected'] = true;
                
                // Calculate priority: URL indicator (highest) > name indicator > known priority
                if ($hasFrenchIndicator) {
                    $source['vf_priority'] = 5;
                } elseif ($nameHasFrench) {
                    $source['vf_priority'] = 4;
                } else {
                    $source['vf_priority'] = $vfPriority;
                }
                
                $vfSources[] = $source;
            } else {
                // Lower priority sources - might still have VF but less likely
                $source['vf_detected'] = false;
                $source['vf_priority'] = $vfPriority;
                $nonVfSources[] = $source;
            }
        }

        // Sort VF sources by priority (highest first)
        usort($vfSources, function($a, $b) {
            return ($b['vf_priority'] ?? 0) - ($a['vf_priority'] ?? 0);
        });

        // Sort non-VF sources by priority too
        usort($nonVfSources, function($a, $b) {
            return ($b['vf_priority'] ?? 0) - ($a['vf_priority'] ?? 0);
        });

        // Combine: VF sources first, then others
        return array_merge($vfSources, $nonVfSources);
    }

    /**
     * Check if URL contains French language indicators
     */
    private function hasFrenchIndicator(string $url): bool
    {
        $indicators = ['lang=fr', 'lang=FR', 'lang=french', 'ds_lang=fr', 'ds_lang=FR', 'locale=fr', 'locale=FR'];
        
        foreach ($indicators as $indicator) {
            if (stripos($url, $indicator) !== false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Test if a source URL is accessible (quick HEAD request)
     */
    private function testSourceAccessibility(string $url): bool
    {
        try {
            $response = $this->httpClient->request('HEAD', $url, [
                'max_redirects' => 3,
                'timeout' => 3,
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ]
            ]);
            
            // If we get a response (even if redirected), the source exists
            return $response->getStatusCode() < 500;
        } catch (\Exception $e) {
            // Source not accessible or timeout
            return false;
        }
    }

    /**
     * Get source priority based on known VF availability
     * This can be enhanced with a database of known VF sources
     */
    public function getSourceVFPriority(string $sourceId): int
    {
        // Priority mapping: higher number = more likely to have VF
        // Sources with priority >= 3 are automatically marked as VF detected
        $priorityMap = [
            // Services spécialisés VF (priorité maximale)
            'vidsrc-vf-specialized' => 10,  // VidSrc VF Spécialisé (vf=true)
            'vidsrcto-vf-specialized' => 10, // VidSrc.to VF Spécialisé (vf=true)
            'superembed-vf-specialized' => 9, // SuperEmbed VF Spécialisé (vf=true)
            '2embed-vf-specialized' => 9,    // 2Embed VF Spécialisé (vf=true)
            'vidsrc-alt-vf' => 8,            // VidSrc Alt VF
            // Services standards avec recherche VF
            'vidsrcv2-vf' => 7,  // VidSrc V2 avec recherche VF explicite (prefer_audio=fr)
            'vidsrcto-vf' => 7,   // VidSrc.to avec recherche VF explicite (prefer_audio=fr)
            'superembed-vf' => 6, // SuperEmbed avec recherche VF explicite
            '2embed-vf' => 6,     // 2Embed avec recherche VF explicite
            // Services standards
            'vidsrcv2' => 4,      // VidSrc V2 - known to have good VF support (agrégateur, souvent VF)
            'vidsrcto' => 4,      // VidSrc.to - good VF support (agrégateur populaire)
            'superembed' => 3,    // SuperEmbed - decent VF support (agrégateur)
            '2embed' => 3,        // 2Embed - decent VF support (agrégateur)
            'autoembed' => 2,     // AutoEmbed - some VF (moins fiable)
            'multiembed' => 2,    // MultiEmbed - some VF (moins fiable)
        ];

        return $priorityMap[$sourceId] ?? 1;
    }
}

