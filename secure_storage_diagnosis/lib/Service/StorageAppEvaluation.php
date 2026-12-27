<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

class StorageAppEvaluation {
    /**
     * @return array<string, mixed>
     */
    public function evaluate(): array {
        return [
            'built' => false,
            'evaluation' => 'not_built',
            'pass' => null,
            'summary' => 'The storage app is not built yet. This dashboard does not report a pass for it.',
        ];
    }
}
