<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\Http\Client\IClientService;
use OCP\IConfig;

class OutboundProbe {
    private const TIMEOUT_SECONDS = 10;
    private const ADDRESS_SAMPLES = 3;
    private const MAX_TOKEN_LENGTH = 2048;
    private const MAX_SCANNER_URL_LENGTH = 2048;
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
    public function run(?string $scannerUrl, ?string $scannerToken = null): array {
        $https443 = $this->request('https_443', self::HTTPS_443_URL);
        $http80 = $this->request('http_80', self::HTTP_80_URL);
        $https8443 = $this->request('https_8443', self::HTTPS_8443_URL);
        $scanner = $this->probeScanner($scannerUrl, $scannerToken);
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
                    ? 'The scanner probe authenticates with a bearer token. HTTP 2xx counts as readiness. HTTP 4xx counts as connectivity only. This is not a scan. Installing this app does not prove the route.'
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
    private function probeScanner(?string $scannerUrl, ?string $scannerToken): array {
        $scannerUrl = $scannerUrl !== null ? trim($scannerUrl) : '';
        $scannerToken = $scannerToken !== null ? trim($scannerToken) : '';
        if ($scannerUrl === '') {
            return [
                'configured' => false,
                'url' => null,
                'authenticated' => false,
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
                'authenticated' => false,
                'reached' => false,
                'ready' => false,
                'http_success' => false,
                'error' => $validation,
            ];
        }

        $tokenError = $this->validateScannerToken($scannerToken);
        if ($tokenError !== null) {
            return [
                'configured' => true,
                'url' => $scannerUrl,
                'authenticated' => false,
                'reached' => false,
                'ready' => false,
                'http_success' => false,
                'error' => $tokenError,
                'note' => 'The scanner probe requires a bearer token. This is not a scan.',
            ];
        }

        $result = $this->request('scanner_https_443', $scannerUrl, [
            'Authorization' => 'Bearer ' . $scannerToken,
        ], $scannerToken, false);
        $status = isset($result['status']) && is_int($result['status']) ? $result['status'] : null;
        $result['configured'] = true;
        $result['url'] = $scannerUrl;
        $result['authenticated'] = true;
        $result['ready'] = ($result['reached'] === true) && $status !== null && $status >= 200 && $status < 300;
        $result['note'] = 'HTTP 2xx counts as scanner readiness. HTTP 4xx counts as connectivity only. This is not a scan.';
        return $result;
    }

    private function validateScannerUrl(string $url): ?string {
        if (strlen($url) > self::MAX_SCANNER_URL_LENGTH) {
            return 'Scanner URL is too long.';
        }
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return 'Scanner URL must be an absolute HTTPS URL.';
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'Scanner URL must not contain userinfo.';
        }
        if (strtolower($parts['scheme']) !== 'https') {
            return 'Scanner URL must use HTTPS.';
        }
        $port = $parts['port'] ?? 443;
        if ((int)$port !== 443) {
            return 'Scanner URL must use port 443.';
        }
        if ($this->isBlockedScannerHost((string)$parts['host'])) {
            return 'Scanner URL host is not a public address.';
        }
        return null;
    }

    private function isBlockedScannerHost(string $host): bool {
        $normalized = strtolower(trim($host, '[]'));
        if ($normalized === '' || $normalized === 'localhost' || str_ends_with($normalized, '.localhost')) {
            return true;
        }
        if (filter_var($normalized, FILTER_VALIDATE_IP)) {
            return $this->isBlockedScannerIp($normalized);
        }
        $resolved = gethostbynamel($normalized);
        if (!is_array($resolved)) {
            return false;
        }
        foreach ($resolved as $ip) {
            if ($this->isBlockedScannerIp($ip)) {
                return true;
            }
        }
        return false;
    }

    private function isBlockedScannerIp(string $ip): bool {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    private function validateScannerToken(string $token): ?string {
        if ($token === '') {
            return 'Scanner bearer token is required.';
        }
        if (strlen($token) > self::MAX_TOKEN_LENGTH) {
            return 'Scanner bearer token is too long.';
        }
        if (preg_match('/[\r\n]/', $token) === 1) {
            return 'Scanner bearer token is not valid.';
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
     * @param array<string, string> $extraHeaders
     * @return array<string, mixed>
     */
    private function request(string $name, string $url, array $extraHeaders = [], ?string $secret = null, bool $followRedirects = true): array {
        $client = $this->clientService->newClient();
        $started = microtime(true);
        $headers = [
            'User-Agent' => 'secure_storage_diagnosis/0.4.0',
            'Accept' => '*/*',
        ];
        foreach ($extraHeaders as $header => $value) {
            $headers[$header] = $value;
        }
        try {
            $response = $client->get($url, [
                'timeout' => self::TIMEOUT_SECONDS,
                'connect_timeout' => self::TIMEOUT_SECONDS,
                'http_errors' => false,
                'allow_redirects' => $followRedirects ? [
                    'max' => 3,
                    'protocols' => str_starts_with($url, 'https://') ? ['https'] : ['http', 'https'],
                ] : false,
                'headers' => $headers,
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
                'error' => $this->redactSecret($e->getMessage(), $secret),
            ];
        }
    }

    private function redactSecret(string $message, ?string $secret): string {
        if ($secret === null || $secret === '') {
            return $message;
        }
        return str_replace($secret, '[redacted]', $message);
    }
}
