<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Migration;

use OCA\SecureStorageDiagnosis\Service\LastReport;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

class ClearLastReport implements IRepairStep {
    public function __construct(
        private LastReport $lastReport,
    ) {
    }

    public function getName(): string {
        return 'Clear the stored Secure Storage Diagnosis report';
    }

    public function run(IOutput $output): void {
        $this->lastReport->clear();
        $output->info('Stored Secure Storage Diagnosis report cleared.');
    }
}
