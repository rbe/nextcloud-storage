<?php
declare(strict_types=1);

/** @var array<string, mixed> $_ */
$dashboard = $_['dashboard'] ?? [];
$system = is_array($dashboard['system_status'] ?? null) ? $dashboard['system_status'] : [];
$evaluation = is_array($dashboard['storage_app_evaluation'] ?? null) ? $dashboard['storage_app_evaluation'] : [];
$instanceUrl = is_array($dashboard['instance_url'] ?? null) ? $dashboard['instance_url'] : [];
$tests = is_array($dashboard['test_results'] ?? null) ? $dashboard['test_results'] : [];
$e2ee = is_array($system['e2ee'] ?? null) ? $system['e2ee'] : [];
$storage = is_array($system['primary_storage'] ?? null) ? $system['primary_storage'] : [];
$requirements = is_array($evaluation['requirements'] ?? null) ? $evaluation['requirements'] : [];

$statusLabel = static function (string $status): string {
    return match ($status) {
        'met' => 'Met',
        'limitation' => 'Limitation',
        default => 'Unknown',
    };
};
?>
<div id="secure-storage-diagnosis" class="section">
    <h2>Secure Storage Diagnosis</h2>
    <p class="settings-hint">
        This dashboard shows system status, Secure Storage suitability, and diagnosis test results.
        Download JSON exports the same diagnosis report.
        This app is not the storage app.
        A generic HTTPS 443 probe does not prove the scanner route. Connectivity is not scanner readiness, and a probe is not a scan.
    </p>

    <section id="secure-storage-diagnosis-system-status" class="secure-storage-diagnosis-panel">
        <h3>System status</h3>
        <dl>
            <dt>Nextcloud</dt>
            <dd id="secure-storage-diagnosis-nc-version"><?php p((string)($system['nextcloud_version'] ?? '')); ?></dd>
            <dt>PHP</dt>
            <dd id="secure-storage-diagnosis-php-version"><?php p((string)($system['php_version'] ?? '')); ?></dd>
            <dt>End-to-End Encryption</dt>
            <dd id="secure-storage-diagnosis-e2ee">
                <?php
                $e2eeState = (string)($e2ee['state'] ?? '');
                if ($e2eeState === '') {
                    $e2eeState = !empty($e2ee['enabled']) ? 'enabled' : (!empty($e2ee['installed']) ? 'disabled' : 'absent');
                }
                $e2eeLabel = match ($e2eeState) {
                    'enabled' => 'Enabled',
                    'disabled' => 'Installed and disabled',
                    'absent' => 'Not installed',
                    default => 'Unknown',
                };
                if (array_key_exists('scan_complete', $e2ee) && $e2ee['scan_complete'] !== true) {
                    $e2eeLabel .= '; folder scan incomplete';
                }
                p($e2eeLabel);
                ?>
            </dd>
            <dt>Primary storage</dt>
            <dd id="secure-storage-diagnosis-storage"><?php p((string)($storage['storage_label'] ?? 'Unknown storage')); ?></dd>
        </dl>
    </section>

    <section id="secure-storage-diagnosis-storage-app" class="secure-storage-diagnosis-panel">
        <h3>Secure Storage suitability</h3>
        <p id="secure-storage-diagnosis-evaluation"><?php p((string)($evaluation['summary'] ?? 'The storage app is not built yet. This dashboard does not report a pass for it.')); ?></p>
        <ul id="secure-storage-diagnosis-requirements" class="secure-storage-diagnosis-requirements">
            <?php foreach ($requirements as $requirement): ?>
                <?php
                if (!is_array($requirement)) {
                    continue;
                }
                $status = (string)($requirement['status'] ?? 'unknown');
                ?>
                <li class="secure-storage-diagnosis-requirement">
                    <div class="secure-storage-diagnosis-requirement-head">
                        <strong><?php p((string)($requirement['title'] ?? '')); ?></strong>
                        <span class="secure-storage-diagnosis-status secure-storage-diagnosis-status-<?php p($status); ?>">
                            <?php p($statusLabel($status)); ?>
                        </span>
                    </div>
                    <p><?php p((string)($requirement['reason'] ?? '')); ?></p>
                    <p class="settings-hint">Next step: <?php p((string)($requirement['next_step'] ?? '')); ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section id="secure-storage-diagnosis-tests" class="secure-storage-diagnosis-panel">
        <h3>Test results</h3>
        <dl>
            <dt>Instance URL</dt>
            <dd id="secure-storage-diagnosis-instance-url"><?php p((string)($instanceUrl['reached_at'] ?? 'unknown')); ?></dd>
            <dt>HTTPS URL</dt>
            <dd id="secure-storage-diagnosis-https-url">
                <?php
                $httpsUrl = $instanceUrl['https_url'] ?? null;
                p(is_string($httpsUrl) && $httpsUrl !== '' ? $httpsUrl : 'This instance is not reached over HTTPS.');
                ?>
            </dd>
            <dt>HTTPS check</dt>
            <dd id="secure-storage-diagnosis-https-check"><?php p(!empty($tests['ran']) ? 'See the latest run.' : 'Not run yet.'); ?></dd>
            <dt>Scanner HTTPS URL</dt>
            <dd id="secure-storage-diagnosis-scanner-url">Not given.</dd>
            <dt>Scanner HTTPS check</dt>
            <dd id="secure-storage-diagnosis-scanner-check"><?php p(!empty($tests['ran']) ? 'See the latest run.' : 'Not run yet.'); ?></dd>
            <dt>File-id replace</dt>
            <dd id="secure-storage-diagnosis-file-id"><?php p($tests['file_id_replace']['reason'] ?? 'Unknown. No verified replacement.'); ?></dd>
        </dl>
        <p>
            <label for="secure-storage-diagnosis-scanner">Scanner URL (HTTPS, port 443)</label><br>
            <input type="url" id="secure-storage-diagnosis-scanner" name="scannerUrl" placeholder="https://scanner.example:443/health" size="60">
        </p>
        <p>
            <label for="secure-storage-diagnosis-scanner-token">Scanner bearer token</label><br>
            <input type="password" id="secure-storage-diagnosis-scanner-token" name="scannerToken" autocomplete="off" size="60">
        </p>
        <p>
            <input type="checkbox" id="secure-storage-diagnosis-probe">
            <label for="secure-storage-diagnosis-probe">Test file-ID replacement in private app data (create, replace and remove one temporary file)</label>
        </p>
        <p>
            <button type="button" id="secure-storage-diagnosis-run" class="primary">Run diagnosis</button>
            <button type="button" id="secure-storage-diagnosis-export">Download JSON</button>
        </p>
        <p id="secure-storage-diagnosis-status" class="hidden" role="status" aria-live="polite"></p>
    </section>
</div>
