<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\Http\Client\IClientService;
use OCP\IConfig;

class OutboundProbe {
    private const TIMEOUT_SECONDS = 10;
    private const ADDRESS_SAMPLES = 3;
    private const HTTPS_443_URL = 'https://example.com/';
    private const HTTP_80_URL = 'http://example.com/';
    private const HTTPS_8443_URL = 'https://example.com:8443/';
    private const ADDRESS_ECHO_URL = 'https://api.ipify.org?format=json';

    public function __construct(
        private IClientService $clientService,
        private IConfig $config,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function run(?string $scannerUrl): array {
        $https443 = $this->request('https_443', self::HTTPS_443_URL);
        $http80 = $this->request('http_80', self::HTTP_80_URL);
        $https8443 = $this->request('https_8443', self::HTTPS_8443_URL);
        $scanner = $this->probeScanner($scannerUrl);
        $addresses = $this->sampleOutboundAddresses();

        $https443Ok = $https443['reached'] === true;
        $scannerConfigured = $scanner['configured'] === true;
        $scannerReached = $scanner['reached'] === true;
        $scannerReady = $scannerConfigured && (($scanner['ready'] ?? false) === true);

        return [
            'allow_local_remote_servers' => $this->config->getSystemValueBool('allow_local_remote_servers', false),
            'outbound_https_443' => [
                'generic_probe' => $https443,
                'scanner_probe' => $scanner,
                'generic_https_443_reached' => $https443Ok,
                'scanner_https_443_reached' => $scannerConfigured ? $scannerReached : null,
                'scanner_https_443_ready' => $scannerConfigured ? $scannerReady : null,
                'scanner_route_proven' => $scannerReady,
                'note' => $scannerConfigured
                    ? 'HTTPS 443 connectivity to the scanner URL is not scanner readiness and is not a scan. An HTTP failure does not prove readiness. Installing this app does not prove the route.'
                    : 'No scanner URL was given. The generic HTTPS 443 probe does not prove the route to the user scanner.',
            ],
            'outbound_filtering' => [
                'https_443' => $https443,
                'http_80' => $http80,
                'https_8443' => $https8443,
                'https_443_reached' => $https443Ok,
                'http_80_reached' => $http80['reached'] === true,
                'https_8443_reached' => $https8443['reached'] === true,
                'note' => 'These requests show which of the probed destinations answered from this instance. They do not name a host firewall policy.',
            ],
            'outbound_address_stability' => $addresses,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function probeScanner(?string $scannerUrl): array {
        $scannerUrl = $scannerUrl !== null ? trim($scannerUrl) : '';
        if ($scannerUrl === '') {
            return [
                'configured' => false,
                'url' => null,
                'reached' => false,
                'ready' => false,
                'http_success' => false,
                'note' => 'Scanner URL not provided.',
            ];
        }

        $validation = $this->validateScannerUrl($scannerUrl);
        if ($validation !== null) {
            return [
                'configured' => true,
                'url' => $scannerUrl,
                'reached' => false,
                'ready' => false,
                'http_success' => false,
                'error' => $validation,
            ];
        }

        $result = $this->request('scanner_https_443', $scannerUrl);
        $result['configured'] = true;
        $result['url'] = $scannerUrl;
        $result['ready'] = ($result['reached'] === true) && (($result['http_success'] ?? false) === true);
        $result['note'] = 'Connectivity to this URL is not scanner readiness and is not a scan.';
        return $result;
    }

    private function validateScannerUrl(string $url): ?string {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return 'Scanner URL must be an absolute HTTPS URL.';
        }
        if (strtolower($parts['scheme']) !== 'https') {
            return 'Scanner URL must use HTTPS.';
        }
        $port = $parts['port'] ?? 443;
        if ((int)$port !== 443) {
            return 'Scanner URL must use port 443.';
        }
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleOutboundAddresses(): array {
        $samples = [];
        $observed = [];
        for ($i = 1; $i <= self::ADDRESS_SAMPLES; $i++) {
            $sample = $this->request('address_sample_' . $i, self::ADDRESS_ECHO_URL);
            $ip = null;
            if ($sample['reached'] === true && isset($sample['body'])) {
                $decoded = json_decode((string)$sample['body'], true);
                if (is_array($decoded) && isset($decoded['ip']) && is_string($decoded['ip'])) {
                    $ip = $decoded['ip'];
                    $observed[] = $ip;
                } elseif (is_string($sample['body']) && filter_var(trim($sample['body']), FILTER_VALIDATE_IP)) {
                    $ip = trim($sample['body']);
                    $observed[] = $ip;
                }
            }
            $sample['observed_ip'] = $ip;
            unset($sample['body']);
            $samples[] = $sample;
        }

        $unique = array_values(array_unique($observed));
        $stableDuringRun = count($observed) === self::ADDRESS_SAMPLES && count($unique) === 1;

        return [
            'echo_url' => self::ADDRESS_ECHO_URL,
            'samples' => $samples,
            'observed_addresses' => $unique,
            'same_address_during_this_run' => $stableDuringRun,
            'note' => 'This reports the source address an echo service saw during this run. It does not prove long-term outbound-address stability.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $name, string $url): array {
        $client = $this->clientService->newClient();
        $started = microtime(true);
        try {
            $response = $client->get($url, [
                'timeout' => self::TIMEOUT_SECONDS,
                'connect_timeout' => self::TIMEOUT_SECONDS,
                'http_errors' => false,
                'allow_redirects' => [
                    'max' => 3,
                    'protocols' => str_starts_with($url, 'https://') ? ['https'] : ['http', 'https'],
                ],
                'headers' => [
                    'User-Agent' => 'secure_storage_diagnosis/0.1.0',
                    'Accept' => '*/*',
                ],
            ]);
            $status = $response->getStatusCode();
            $result = [
                'name' => $name,
                'url' => $url,
                'reached' => true,
                'status' => $status,
                'http_success' => $status >= 200 && $status < 300,
                'elapsed_ms' => (int)round((microtime(true) - $started) * 1000),
            ];
            if (str_starts_with($name, 'address_sample_')) {
                $body = $response->getBody();
                if (strlen($body) > 128) {
                    $body = substr($body, 0, 128);
                }
                $result['body'] = $body;
            }
            return $result;
        } catch (\Throwable $e) {
            return [
                'name' => $name,
                'url' => $url,
                'reached' => false,
                'http_success' => false,
                'elapsed_ms' => (int)round((microtime(true) - $started) * 1000),
                'error' => $e->getMessage(),
            ];
        }
    }
}
