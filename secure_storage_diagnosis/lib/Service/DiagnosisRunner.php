<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IConfig;
use OCP\Util;

class DiagnosisRunner {
    public function __construct(
        private OutboundProbe $outboundProbe,
        private E2eeProbe $e2eeProbe,
        private StorageProbe $storageProbe,
        private FileIdProbe $fileIdProbe,
        private Dashboard $dashboard,
        private LastReport $lastReport,
        private ReportExport $reportExport,
        private IConfig $config,
        private ITimeFactory $timeFactory,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(?string $userId = null): array {
        return $this->dashboard->snapshot($userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function run(?string $scannerUrl = null, ?string $userId = null, ?string $scannerToken = null, bool $fileIdProbe = false): array {
        $checks = [
            'outbound' => $this->outboundProbe->run($scannerUrl, $scannerToken),
            'e2ee' => $this->e2eeProbe->run(),
            'primary_storage' => $this->storageProbe->run($userId),
            'file_id_replace' => $this->fileIdProbe->run($fileIdProbe),
        ];

        $dashboard = $this->dashboard->withTestResults($checks, $userId);
        $report = [
            'generated_at' => $this->timeFactory->getDateTime()->format(DATE_ATOM),
            'target' => [
                'nextcloud' => '34.0.6',
                'php' => '8.5.13',
            ],
            'runtime' => [
                'nextcloud_version' => implode('.', Util::getVersion()),
                'php_version' => PHP_VERSION,
                'instance_id' => $this->config->getSystemValueString('instanceid', ''),
            ],
            'system_facts' => $dashboard['system_facts'] ?? [],
            'checks' => $checks,
            'dashboard' => $dashboard,
        ];
        $this->lastReport->save($this->reportExport->withoutSecrets($report));

        return $report;
    }

    /**
     * @return array<string, mixed>
     */
    public function exportReport(?string $userId = null): array {
        $stored = $this->lastReport->read();
        $report = $stored ?? $this->snapshotReport($userId);
        return $this->reportExport->withoutSecrets($this->withCurrentSystemFacts($report, $userId));
    }

    /**
     * @param array<string, mixed> $report
     * @return array<string, mixed>
     */
    private function withCurrentSystemFacts(array $report, ?string $userId): array {
        $facts = $this->dashboard->snapshot($userId)['system_facts'] ?? [];
        $report['system_facts'] = $facts;
        if (isset($report['dashboard']) && is_array($report['dashboard'])) {
            $report['dashboard']['system_facts'] = $facts;
        }
        return $report;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotReport(?string $userId): array {
        $dashboard = $this->dashboard->snapshot($userId);
        return [
            'generated_at' => $this->timeFactory->getDateTime()->format(DATE_ATOM),
            'target' => [
                'nextcloud' => '34.0.6',
                'php' => '8.5.13',
            ],
            'runtime' => [
                'nextcloud_version' => implode('.', Util::getVersion()),
                'php_version' => PHP_VERSION,
                'instance_id' => $this->config->getSystemValueString('instanceid', ''),
            ],
            'system_facts' => $dashboard['system_facts'] ?? [],
            'checks' => [
                'ran' => false,
                'note' => 'Run diagnosis to collect test results, including the HTTPS check.',
            ],
            'dashboard' => $dashboard,
        ];
    }
}
