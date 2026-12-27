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
?>
<div id="secure-storage-diagnosis" class="section">
    <h2>Secure Storage Diagnosis</h2>
    <p class="settings-hint">
        This dashboard shows system status, the storage app evaluation, and diagnosis test results.
        This app is not the storage app.
        Give the user HTTPS scanner URL on port 443 to prove that route. A generic HTTPS 443 probe does not prove the scanner route.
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
                <?php p(!empty($e2ee['enabled']) ? 'enabled' : 'not enabled'); ?>
                <?php if (!empty($e2ee['version'])): ?>
                    (<?php p((string)$e2ee['version']); ?>)
                <?php endif; ?>
            </dd>
            <dt>Primary storage</dt>
            <dd id="secure-storage-diagnosis-storage"><?php p((string)($storage['inferred_primary_storage'] ?? 'unknown')); ?></dd>
        </dl>
    </section>

    <section id="secure-storage-diagnosis-storage-app" class="secure-storage-diagnosis-panel">
        <h3>Storage app evaluation</h3>
        <p id="secure-storage-diagnosis-evaluation"><?php p((string)($evaluation['summary'] ?? 'The storage app is not built yet. This dashboard does not report a pass for it.')); ?></p>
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
        </dl>
        <p>
            <label for="secure-storage-diagnosis-scanner">Scanner URL (HTTPS, port 443)</label><br>
            <input type="url" id="secure-storage-diagnosis-scanner" name="scannerUrl" placeholder="https://scanner.example:443/health" size="60">
        </p>
        <p>
            <button type="button" id="secure-storage-diagnosis-run" class="primary">Run diagnosis</button>
        </p>
        <p id="secure-storage-diagnosis-status" class="hidden"></p>
        <ul id="secure-storage-diagnosis-test-list" class="hidden"></ul>
    </section>
</div>
