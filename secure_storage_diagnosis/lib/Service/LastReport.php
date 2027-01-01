<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCA\SecureStorageDiagnosis\AppInfo\Application;
use OCP\IConfig;

class LastReport {
    private const KEY = 'last_report';

    public function __construct(
        private IConfig $config,
    ) {
    }

    /**
     * @param array<string, mixed> $report
     */
    public function save(array $report): void {
        $this->config->setAppValue(
            Application::APP_ID,
            self::KEY,
            json_encode($report, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function read(): ?array {
        $raw = $this->config->getAppValue(Application::APP_ID, self::KEY, '');
        if ($raw === '') {
            return null;
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    public function clear(): void {
        $this->config->deleteAppValue(Application::APP_ID, self::KEY);
    }
}
