<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

class ReportExport {
    public const FILENAME = 'secure-storage-diagnosis-report.json';

    /** @var list<string> */
    private const SECRET_KEYS = [
        'scannertoken',
        'scanner_token',
        'token',
        'password',
        'secret',
        'authorization',
        'bearer',
        'dbpassword',
        'passwordsalt',
        'smtppassword',
        'redispassword',
        'datadirectory',
    ];

    /**
     * @param array<string, mixed> $report
     */
    public function encode(array $report): string {
        return json_encode(
            $this->withoutSecrets($report),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ) . "\n";
    }

    /**
     * @param array<string, mixed> $report
     * @return array<string, mixed>
     */
    public function withoutSecrets(array $report): array {
        $clean = $this->clean($report);
        return is_array($clean) ? $clean : [];
    }

    private function clean(mixed $value): mixed {
        if (!is_array($value)) {
            return $value;
        }

        $clean = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && $this->isSecretKey($key)) {
                continue;
            }
            $clean[$key] = $this->clean($item);
        }
        return $clean;
    }

    private function isSecretKey(string $key): bool {
        return in_array(strtolower($key), self::SECRET_KEYS, true);
    }
}
