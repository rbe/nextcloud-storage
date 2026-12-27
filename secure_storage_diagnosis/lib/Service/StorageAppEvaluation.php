<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

class StorageAppEvaluation {
    /**
     * @param array<string, mixed> $systemStatus
     * @param array<string, mixed> $instanceUrl
     * @param array<string, mixed> $testResults
     * @return array<string, mixed>
     */
    public function evaluate(array $systemStatus, array $instanceUrl, array $testResults): array {
        $requirements = [
            $this->runtimeRequirement($systemStatus),
            $this->httpsRequirement($instanceUrl),
            $this->storageRequirement($systemStatus),
            $this->e2eeRequirement($systemStatus),
            $this->fileIdRequirement($testResults),
            $this->genericHttpsRequirement($testResults),
            $this->scannerRequirement($testResults),
            $this->storageAppRequirement(),
            $this->hostedRequirement(),
            $this->durabilityRequirement(),
            $this->uploadLimitRequirement(),
        ];

        return [
            'built' => false,
            'evaluation' => 'suitability',
            'pass' => null,
            'summary' => $this->summary($requirements),
            'requirements' => $requirements,
        ];
    }

    /**
     * @param list<array<string, mixed>> $requirements
     */
    private function summary(array $requirements): string {
        $met = 0;
        $limitation = 0;
        $unknown = 0;
        foreach ($requirements as $requirement) {
            $status = $requirement['status'] ?? '';
            if ($status === 'met') {
                $met++;
            } elseif ($status === 'limitation') {
                $limitation++;
            } else {
                $unknown++;
            }
        }

        return 'Secure Storage suitability: '
            . $met . ' met, '
            . $limitation . ' limitation'
            . ($limitation === 1 ? '' : 's')
            . ', '
            . $unknown . ' unknown or not tested. '
            . 'The storage app is not built yet. This dashboard does not report a pass for it.';
    }

    /**
     * @param array<string, mixed> $systemStatus
     * @return array<string, mixed>
     */
    private function runtimeRequirement(array $systemStatus): array {
        $nextcloud = (string)($systemStatus['nextcloud_version'] ?? '');
        $php = (string)($systemStatus['php_version'] ?? '');
        $ncOk = ($systemStatus['nextcloud_matches_target'] ?? false) === true;
        $phpOk = ($systemStatus['php_matches_target'] ?? false) === true;
        if ($ncOk && $phpOk) {
            return $this->row(
                'runtime',
                'Nextcloud 34.0.6 and PHP 8.5.13',
                'ADR-2026-12-27-j5p',
                'met',
                'This instance reports Nextcloud ' . $nextcloud . ' and PHP ' . $php . '.',
                'Keep the local pod pinned to those versions.',
            );
        }

        return $this->row(
            'runtime',
            'Nextcloud 34.0.6 and PHP 8.5.13',
            'ADR-2026-12-27-j5p',
            'limitation',
            'This instance reports Nextcloud ' . ($nextcloud !== '' ? $nextcloud : 'unknown')
                . ' and PHP ' . ($php !== '' ? $php : 'unknown') . '.',
            'Run Secure Storage on Nextcloud 34.0.6 and PHP 8.5.13.',
        );
    }

    /**
     * @param array<string, mixed> $instanceUrl
     * @return array<string, mixed>
     */
    private function httpsRequirement(array $instanceUrl): array {
        $reachedAt = is_string($instanceUrl['reached_at'] ?? null) ? $instanceUrl['reached_at'] : '';
        $overHttps = ($instanceUrl['reached_over_https'] ?? false) === true;
        if ($overHttps) {
            return $this->row(
                'instance-https',
                'Instance reached over HTTPS',
                'ADR-2026-12-27-ydh',
                'met',
                'The instance URL is ' . $reachedAt . '.',
                'Keep HTTPS for the storage app protocol.',
            );
        }

        return $this->row(
            'instance-https',
            'Instance reached over HTTPS',
            'ADR-2026-12-27-ydh',
            'limitation',
            'The instance URL is ' . ($reachedAt !== '' ? $reachedAt : 'unknown')
                . '. App routes refuse plain HTTP. Local Podman may use a documented HTTP exception that Storage Share must not use.',
            'Reach this instance over HTTPS before hosted acceptance.',
        );
    }

    /**
     * @param array<string, mixed> $systemStatus
     * @return array<string, mixed>
     */
    private function storageRequirement(array $systemStatus): array {
        $storage = is_array($systemStatus['primary_storage'] ?? null) ? $systemStatus['primary_storage'] : [];
        $inferred = (string)($storage['inferred_primary_storage'] ?? 'unknown');
        $label = $this->storageLabel($inferred);
        if ($inferred === 'local_or_home') {
            return $this->row(
                'home-storage',
                'Home storage for the Files API',
                'ADR-2026-12-27-96v',
                'met',
                'Public APIs infer ' . $label . '. They do not name the host disk.',
                'Keep Secure Storage on each user’s own home storage.',
            );
        }
        if ($inferred === 'objectstore') {
            return $this->row(
                'home-storage',
                'Home storage for the Files API',
                'ADR-2026-12-27-96v',
                'limitation',
                'Public APIs infer ' . $label . '.',
                'Confirm that protocol-managed files still live on each user’s home storage.',
            );
        }

        return $this->row(
            'home-storage',
            'Home storage for the Files API',
            'ADR-2026-12-27-96v',
            'unknown',
            'Public APIs did not name the primary storage type.',
            'Record the primary storage type on this instance.',
        );
    }

    /**
     * @param array<string, mixed> $systemStatus
     * @return array<string, mixed>
     */
    private function e2eeRequirement(array $systemStatus): array {
        $e2ee = is_array($systemStatus['e2ee'] ?? null) ? $systemStatus['e2ee'] : [];
        $enabled = ($e2ee['enabled'] ?? false) === true;
        $installed = ($e2ee['installed'] ?? false) === true;
        $state = (string)($e2ee['state'] ?? ($enabled ? 'enabled' : ($installed ? 'disabled' : 'absent')));
        $folderCount = (int)($e2ee['folder_count'] ?? 0);
        $scanComplete = ($e2ee['scan_complete'] ?? false) === true;
        if (!$scanComplete) {
            return $this->row(
                'e2ee-folders',
                'Native End-to-End Encryption folders',
                'ADR-2026-12-27-4w8',
                'unknown',
                'The End-to-End Encryption folder scan was incomplete or failed. Folder locations are unknown.',
                'Run diagnosis again and record a complete folder scan before treating End-to-End Encryption as absent.',
            );
        }
        if ($folderCount > 0) {
            return $this->row(
                'e2ee-folders',
                'Native End-to-End Encryption folders',
                'ADR-2026-12-27-4w8',
                'limitation',
                'End-to-End Encryption is ' . $state . ' and ' . $folderCount . ' encrypted folder'
                    . ($folderCount === 1 ? '' : 's') . ' were found. Secure Storage must exclude those folders from plaintext handling.',
                'Keep native End-to-End Encryption folders out of scanning and plaintext handling.',
            );
        }
        if ($enabled) {
            return $this->row(
                'e2ee-folders',
                'Native End-to-End Encryption folders',
                'ADR-2026-12-27-4w8',
                'limitation',
                'End-to-End Encryption is enabled. No encrypted folder was listed on this complete scan.',
                'Record End-to-End Encryption folder locations on the Storage Share.',
            );
        }
        if ($installed || $state === 'disabled') {
            return $this->row(
                'e2ee-folders',
                'Native End-to-End Encryption folders',
                'ADR-2026-12-27-4w8',
                'met',
                'End-to-End Encryption is installed and disabled on this instance. Disabled is not the same as absent.',
                'If End-to-End Encryption is enabled later, exclude those folders from plaintext handling.',
            );
        }

        return $this->row(
            'e2ee-folders',
            'Native End-to-End Encryption folders',
            'ADR-2026-12-27-4w8',
            'met',
            'End-to-End Encryption is not installed on this instance.',
            'If End-to-End Encryption is installed later, exclude those folders from plaintext handling.',
        );
    }

    /**
     * @param array<string, mixed> $testResults
     * @return array<string, mixed>
     */
    private function fileIdRequirement(array $testResults): array {
        if (($testResults['ran'] ?? false) !== true) {
            return $this->row(
                'file-id-replace',
                'Nextcloud file-id replace',
                'ADR-2026-12-27-j2b',
                'unknown',
                'The file-id replace probe has not run.',
                'Run diagnosis to record whether a Files API replace kept the Nextcloud file id.',
            );
        }

        $fileId = is_array($testResults['file_id_replace'] ?? null) ? $testResults['file_id_replace'] : [];
        if (($fileId['ran'] ?? false) !== true) {
            $error = is_string($fileId['error'] ?? null) ? $fileId['error'] : 'The probe did not run.';
            return $this->row(
                'file-id-replace',
                'Nextcloud file-id replace',
                'ADR-2026-12-27-j2b',
                'unknown',
                $error,
                'Run diagnosis again and record the file-id replace outcome.',
            );
        }

        $kept = ($fileId['replace_kept_file_id'] ?? false) === true;
        $contentUpdated = ($fileId['content_updated'] ?? false) === true;
        $afterCreate = $fileId['file_id_after_create'] ?? 'unknown';
        $afterReplace = $fileId['file_id_after_replace'] ?? 'unknown';
        if (!$contentUpdated) {
            return $this->row(
                'file-id-replace',
                'Nextcloud file-id replace',
                'ADR-2026-12-27-j2b',
                'unknown',
                'The Files API replace did not show changed bytes'
                    . ($kept ? ' even though file id ' . $afterCreate . ' was retained' : '')
                    . '. A retained id without changed content is not a replace.',
                'Run diagnosis again and record both changed bytes and the file id after replace.',
            );
        }
        if ($kept) {
            return $this->row(
                'file-id-replace',
                'Nextcloud file-id replace',
                'ADR-2026-12-27-j2b',
                'met',
                'The Files API replace changed the stored bytes and kept file id ' . $afterCreate
                    . ' after replace (id after replace ' . $afterReplace . '). This is not a durability proof, and a local pass is not Storage Share acceptance.',
                'Repeat this probe on the Storage Share before promising file-id replace there.',
            );
        }

        return $this->row(
            'file-id-replace',
            'Nextcloud file-id replace',
            'ADR-2026-12-27-j2b',
            'limitation',
            'The Files API replace did not keep the file id (create ' . $afterCreate
                . ', replace ' . $afterReplace . '). Do not promise Nextcloud file-id replace on this storage.',
            'Keep the app object id and the second recovery copy even if the Nextcloud file id changes.',
        );
    }

    /**
     * @param array<string, mixed> $testResults
     * @return array<string, mixed>
     */
    private function genericHttpsRequirement(array $testResults): array {
        if (($testResults['ran'] ?? false) !== true) {
            return $this->row(
                'generic-https',
                'Generic outbound HTTPS 443',
                'ADR-2026-12-27-kxf',
                'unknown',
                'The generic HTTPS 443 check has not run.',
                'Run diagnosis to record whether this instance can open HTTPS 443.',
            );
        }

        $check = is_array($testResults['https_check'] ?? null) ? $testResults['https_check'] : [];
        $reached = ($check['reached'] ?? false) === true;
        $url = is_string($check['url'] ?? null) ? $check['url'] : 'https://example.com/';
        if ($reached) {
            return $this->row(
                'generic-https',
                'Generic outbound HTTPS 443',
                'ADR-2026-12-27-kxf',
                'met',
                'The generic HTTPS 443 probe reached ' . $url
                    . '. This does not prove the scanner route and is not a scan.',
                'Give the user scanner HTTPS URL and run that check separately.',
            );
        }

        $error = is_string($check['error'] ?? null) ? $check['error'] : 'The probe did not reach the destination.';
        return $this->row(
            'generic-https',
            'Generic outbound HTTPS 443',
            'ADR-2026-12-27-kxf',
            'limitation',
            'The generic HTTPS 443 probe did not reach ' . $url . '. ' . $error,
            'Allow outbound HTTPS 443 from this instance, then run diagnosis again.',
        );
    }

    /**
     * @param array<string, mixed> $testResults
     * @return array<string, mixed>
     */
    private function scannerRequirement(array $testResults): array {
        if (($testResults['ran'] ?? false) !== true) {
            return $this->row(
                'scanner-route',
                'Scanner HTTPS URL on port 443',
                'ADR-2026-12-27-kxf',
                'unknown',
                'The scanner HTTPS check has not run.',
                'Give the user scanner HTTPS URL on port 443 and the bearer token, then run diagnosis.',
            );
        }

        $scanner = is_array($testResults['scanner_https_check'] ?? null) ? $testResults['scanner_https_check'] : [];
        if (($scanner['configured'] ?? false) !== true) {
            return $this->row(
                'scanner-route',
                'Scanner HTTPS URL on port 443',
                'ADR-2026-12-27-kxf',
                'unknown',
                'No scanner URL was given. A generic HTTPS 443 probe does not prove the scanner route, and this is not a scan.',
                'Enter the user scanner HTTPS URL on port 443 and the bearer token, then run diagnosis on the Storage Share.',
            );
        }

        $url = is_string($scanner['url'] ?? null) ? $scanner['url'] : 'the scanner URL';
        $status = $scanner['status'] ?? null;
        $reached = ($scanner['reached'] ?? false) === true;
        $authenticated = ($scanner['authenticated'] ?? false) === true;
        $ready = ($scanner['ready'] ?? false) === true
            || (($scanner['http_success'] ?? false) === true)
            || (is_int($status) && $status >= 200 && $status < 300);
        if (!$authenticated) {
            $error = is_string($scanner['error'] ?? null) ? $scanner['error'] : 'Scanner bearer token is required.';
            return $this->row(
                'scanner-route',
                'Scanner HTTPS URL on port 443',
                'ADR-2026-12-27-kxf',
                'unknown',
                $error . ' The scanner probe must authenticate. This is not a scan.',
                'Enter the scanner bearer token and run diagnosis again. Do not treat this probe as a scan.',
            );
        }
        if ($reached && $ready) {
            return $this->row(
                'scanner-route',
                'Scanner HTTPS URL on port 443',
                'ADR-2026-12-27-kxf',
                'met',
                'The authenticated scanner URL ' . $url . ' answered'
                    . ($status !== null ? ' with HTTP ' . $status : '')
                    . '. HTTP 2xx counts as scanner readiness. This is not a scan verdict. Installing a plugin does not prove the route.',
                'Run the same authenticated scanner URL check on the Storage Share. Do not treat this probe as a scan.',
            );
        }
        if ($reached) {
            $statusClass = is_int($status) && $status >= 400 && $status < 500
                ? 'HTTP 4xx counts as connectivity only, not readiness.'
                : 'An HTTP failure does not prove scanner readiness.';
            return $this->row(
                'scanner-route',
                'Scanner HTTPS URL on port 443',
                'ADR-2026-12-27-kxf',
                'limitation',
                'The scanner URL ' . $url . ' was reached'
                    . ($status !== null ? ' with HTTP ' . $status : '')
                    . '. ' . $statusClass . ' Connectivity is not a scan.',
                'Fix the scanner HTTPS 443 endpoint, then run diagnosis again. A failed route is a scan problem, not an infection.',
            );
        }

        $error = is_string($scanner['error'] ?? null) ? $scanner['error'] : 'The scanner URL did not answer.';
        return $this->row(
            'scanner-route',
            'Scanner HTTPS URL on port 443',
            'ADR-2026-12-27-kxf',
            'limitation',
            'The scanner URL ' . $url . ' did not answer. ' . $error
                . ' This is not a scan verdict.',
            'Fix the scanner HTTPS 443 route, then run diagnosis again. A failed route is a scan problem, not an infection.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function storageAppRequirement(): array {
        return $this->row(
            'storage-app',
            'Storage app installed',
            'ADR-2026-12-27-735',
            'limitation',
            'The storage app is not built yet. This dashboard does not report a pass for it.',
            'Build the storage app only after the share checks and the builder specification exist.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function hostedRequirement(): array {
        return $this->row(
            'hosted-acceptance',
            'Storage Share acceptance',
            'ADR-2026-12-27-j5p',
            'unknown',
            'A local Podman pass is not hosted acceptance. This run does not prove Storage Share support.',
            'Install Secure Storage Diagnosis on the Storage Share and run the same checks there.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function durabilityRequirement(): array {
        return $this->row(
            'durability',
            'Durable write and recovery copy',
            'ADR-2026-12-27-j2b',
            'unknown',
            'No diagnosis probe proves a durable write or a second encrypted recovery copy. A file-id replace result is not durability.',
            'Do not call a write protected until the storage app stages the revision and keeps the recovery copy.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function uploadLimitRequirement(): array {
        return $this->row(
            'upload-limits',
            'Upload and proxy body limits',
            'ADR-2026-12-27-j5p',
            'unknown',
            'The administration-overview upload limit and any proxy body limit were not measured.',
            'Measure those limits on the Storage Share. Do not treat the 10G assumption as a measured limit.',
        );
    }

    private function storageLabel(string $inferred): string {
        return match ($inferred) {
            'local_or_home' => 'local or home storage',
            'objectstore' => 'object store',
            default => 'unknown storage',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function row(
        string $id,
        string $title,
        string $adr,
        string $status,
        string $reason,
        string $nextStep,
    ): array {
        return [
            'id' => $id,
            'title' => $title,
            'adr' => $adr,
            'status' => $status,
            'reason' => $reason,
            'next_step' => $nextStep,
        ];
    }
}
