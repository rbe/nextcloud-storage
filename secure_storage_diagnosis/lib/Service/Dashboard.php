<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\IConfig;
use OCP\Util;

class Dashboard {
    public function __construct(
        private E2eeProbe $e2eeProbe,
        private StorageProbe $storageProbe,
        private InstanceUrl $instanceUrl,
        private StorageAppEvaluation $storageAppEvaluation,
        private SystemFacts $systemFacts,
        private IConfig $config,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(?string $userId = null): array {
        $instanceUrl = $this->instanceUrl->read();
        $systemStatus = $this->systemStatus($userId);
        $testResults = [
            'ran' => false,
            'instance_url' => $instanceUrl['reached_at'],
            'https_url' => $instanceUrl['https_url'],
            'https_check' => null,
            'scanner_https_url' => null,
            'scanner_https_check' => null,
            'file_id_replace' => FileIdProbe::SKIPPED,
            'note' => 'Run diagnosis to collect test results, including the HTTPS check.',
        ];
        return [
            'system_status' => $systemStatus,
            'system_facts' => $this->systemFacts->collect(),
            'storage_app_evaluation' => $this->storageAppEvaluation->evaluate($systemStatus, $instanceUrl, $testResults),
            'instance_url' => $instanceUrl,
            'test_results' => $testResults,
        ];
    }

    /**
     * @param array<string, mixed> $checks
     * @return array<string, mixed>
     */
    public function withTestResults(array $checks, ?string $userId = null): array {
        $dashboard = $this->snapshot($userId);
        $outbound = is_array($checks['outbound'] ?? null) ? $checks['outbound'] : [];
        $https443 = is_array($outbound['outbound_https_443'] ?? null) ? $outbound['outbound_https_443'] : [];
        $genericProbe = is_array($https443['generic_probe'] ?? null) ? $https443['generic_probe'] : [];
        $scannerProbe = is_array($https443['scanner_probe'] ?? null) ? $https443['scanner_probe'] : [];
        $instanceUrl = is_array($dashboard['instance_url']) ? $dashboard['instance_url'] : [];
        $scannerConfigured = ($scannerProbe['configured'] ?? false) === true;
        $scannerUrl = is_string($scannerProbe['url'] ?? null) ? $scannerProbe['url'] : null;

        $dashboard['test_results'] = [
            'ran' => true,
            'instance_url' => $instanceUrl['reached_at'] ?? null,
            'https_url' => $instanceUrl['https_url'] ?? null,
            'https_check' => [
                'name' => 'outbound_https_443',
                'url' => $genericProbe['url'] ?? 'https://example.com/',
                'reached' => ($https443['generic_https_443_reached'] ?? false) === true,
                'status' => $genericProbe['status'] ?? null,
                'error' => $genericProbe['error'] ?? null,
                'note' => 'The generic HTTPS 443 probe does not prove the route to the user scanner.',
            ],
            'scanner_https_url' => $scannerConfigured ? $scannerUrl : null,
            'scanner_https_check' => [
                'name' => 'scanner_https_443',
                'configured' => $scannerConfigured,
                'url' => $scannerConfigured ? $scannerUrl : null,
                'authenticated' => $scannerConfigured ? (($scannerProbe['authenticated'] ?? false) === true) : null,
                'reached' => $scannerConfigured ? (($scannerProbe['reached'] ?? false) === true) : null,
                'ready' => $scannerConfigured ? (($scannerProbe['ready'] ?? false) === true) : null,
                'http_success' => $scannerConfigured ? (($scannerProbe['http_success'] ?? false) === true) : null,
                'status' => $scannerProbe['status'] ?? null,
                'error' => $scannerProbe['error'] ?? null,
                'route_proven' => ($https443['scanner_route_proven'] ?? false) === true,
                'note' => $scannerConfigured
                    ? 'This result is the optional scanner HTTPS URL. It is not the Nextcloud instance URL. HTTP 2xx counts as readiness. HTTP 4xx counts as connectivity only. This is not a scan.'
                    : 'No scanner URL was given. The scanner HTTPS check was not run.',
            ],
            'outbound' => $outbound,
            'file_id_replace' => $checks['file_id_replace'] ?? null,
        ];
        $systemStatus = is_array($dashboard['system_status']) ? $dashboard['system_status'] : [];
        $e2ee = is_array($checks['e2ee'] ?? null) ? $checks['e2ee'] : [];
        if ($e2ee !== []) {
            $systemStatus['e2ee'] = [
                'installed' => $e2ee['installed'] ?? false,
                'enabled' => $e2ee['enabled'] ?? false,
                'state' => $e2ee['state'] ?? 'unknown',
                'version' => $e2ee['version'] ?? null,
                'folder_count' => $e2ee['folder_count'] ?? 0,
                'folder_locations' => $e2ee['folder_locations'] ?? [],
                'scan_complete' => ($e2ee['scan_complete'] ?? false) === true,
                'scan_ran' => ($e2ee['scan_ran'] ?? false) === true,
                'scan_truncated_for_users' => $e2ee['scan_truncated_for_users'] ?? [],
                'scan_failed_for_users' => $e2ee['scan_failed_for_users'] ?? [],
            ];
            $dashboard['system_status'] = $systemStatus;
        }
        $dashboard['storage_app_evaluation'] = $this->storageAppEvaluation->evaluate(
            $systemStatus,
            $instanceUrl,
            $dashboard['test_results'],
        );

        return $dashboard;
    }

    /**
     * @return array<string, mixed>
     */
    private function systemStatus(?string $userId): array {
        $nextcloudVersion = implode('.', Util::getVersion());
        $phpVersion = PHP_VERSION;
        $e2ee = $this->e2eeProbe->readState();
        $storage = $this->storageProbe->run($userId);

        return [
            'nextcloud_version' => $nextcloudVersion,
            'php_version' => $phpVersion,
            'target_nextcloud' => '34.0.6',
            'target_php' => '8.5.13',
            'nextcloud_matches_target' => str_starts_with($nextcloudVersion, '34.0.6'),
            'php_matches_target' => $phpVersion === '8.5.13',
            'instance_id' => $this->config->getSystemValueString('instanceid', ''),
            'e2ee' => [
                'installed' => $e2ee['installed'] ?? false,
                'enabled' => $e2ee['enabled'] ?? false,
                'state' => $e2ee['state'] ?? 'unknown',
                'version' => $e2ee['version'] ?? null,
                'folder_count' => $e2ee['folder_count'] ?? 0,
                'folder_locations' => $e2ee['folder_locations'] ?? [],
                'scan_complete' => ($e2ee['scan_complete'] ?? false) === true,
                'scan_ran' => ($e2ee['scan_ran'] ?? false) === true,
                'scan_truncated_for_users' => $e2ee['scan_truncated_for_users'] ?? [],
                'scan_failed_for_users' => $e2ee['scan_failed_for_users'] ?? [],
            ],
            'primary_storage' => [
                'inferred_primary_storage' => $storage['inferred_primary_storage'] ?? 'unknown',
                'storage_label' => $this->storageLabel((string)($storage['inferred_primary_storage'] ?? 'unknown')),
                'objectstore_configured' => $storage['objectstore_configured'] ?? false,
                'files_external_enabled' => $storage['files_external_enabled'] ?? false,
            ],
        ];
    }

    private function storageLabel(string $inferred): string {
        return match ($inferred) {
            'local_or_home' => 'Local or home storage',
            'objectstore' => 'Object store',
            default => 'Unknown storage',
        };
    }
}
