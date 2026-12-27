(function () {
    const button = document.getElementById('secure-storage-diagnosis-run');
    const input = document.getElementById('secure-storage-diagnosis-scanner');
    const status = document.getElementById('secure-storage-diagnosis-status');
    const testList = document.getElementById('secure-storage-diagnosis-test-list');
    const httpsCheck = document.getElementById('secure-storage-diagnosis-https-check');
    const instanceUrl = document.getElementById('secure-storage-diagnosis-instance-url');
    const httpsUrl = document.getElementById('secure-storage-diagnosis-https-url');
    const scannerUrlNode = document.getElementById('secure-storage-diagnosis-scanner-url');
    const scannerCheck = document.getElementById('secure-storage-diagnosis-scanner-check');
    if (!button || !input || !status || !testList || !httpsCheck || !instanceUrl || !httpsUrl || !scannerUrlNode || !scannerCheck) {
        return;
    }

    function text(value, fallback) {
        if (value === null || value === undefined || value === '') {
            return fallback;
        }
        return String(value);
    }

    function renderDashboard(dashboard) {
        const system = dashboard.system_status || {};
        const evaluation = dashboard.storage_app_evaluation || {};
        const urls = dashboard.instance_url || {};
        const tests = dashboard.test_results || {};
        const e2ee = system.e2ee || {};
        const storage = system.primary_storage || {};

        const nc = document.getElementById('secure-storage-diagnosis-nc-version');
        const php = document.getElementById('secure-storage-diagnosis-php-version');
        const e2eeNode = document.getElementById('secure-storage-diagnosis-e2ee');
        const storageNode = document.getElementById('secure-storage-diagnosis-storage');
        const evaluationNode = document.getElementById('secure-storage-diagnosis-evaluation');
        if (nc) {
            nc.textContent = text(system.nextcloud_version, '');
        }
        if (php) {
            php.textContent = text(system.php_version, '');
        }
        if (e2eeNode) {
            e2eeNode.textContent = e2ee.enabled ? ('enabled' + (e2ee.version ? ' (' + e2ee.version + ')' : '')) : 'not enabled';
        }
        if (storageNode) {
            storageNode.textContent = text(storage.inferred_primary_storage, 'unknown');
        }
        if (evaluationNode) {
            evaluationNode.textContent = text(evaluation.summary, 'The storage app is not built yet. This dashboard does not report a pass for it.');
        }
        instanceUrl.textContent = text(urls.reached_at || tests.instance_url, 'unknown');
        httpsUrl.textContent = text(urls.https_url || tests.https_url, 'This instance is not reached over HTTPS.');

        if (!tests.ran) {
            httpsCheck.textContent = 'Not run yet.';
            scannerUrlNode.textContent = 'Not given.';
            scannerCheck.textContent = 'Not run yet.';
            return;
        }

        const check = tests.https_check || {};
        const reached = check.reached === true ? 'reached' : 'not reached';
        httpsCheck.textContent = reached + (check.status ? ' (HTTP ' + check.status + ')' : '') + (check.url ? ' at ' + check.url : '');

        const scanner = tests.scanner_https_check || {};
        scannerUrlNode.textContent = text(tests.scanner_https_url || scanner.url, 'Not given.');
        if (scanner.configured === true) {
            const scannerReached = scanner.reached === true ? 'reached' : 'not reached';
            scannerCheck.textContent = scannerReached + (scanner.status ? ' (HTTP ' + scanner.status + ')' : '') + (scanner.url ? ' at ' + scanner.url : '');
        } else {
            scannerCheck.textContent = 'Not run. No scanner URL was given.';
        }

        testList.replaceChildren();
        const rows = [
            ['Instance URL', text(tests.instance_url, 'unknown')],
            ['HTTPS URL', text(tests.https_url, 'This instance is not reached over HTTPS.')],
            ['HTTPS check', httpsCheck.textContent],
            ['Scanner HTTPS URL', scannerUrlNode.textContent],
            ['Scanner HTTPS check', scannerCheck.textContent],
            ['File-id replace', tests.file_id_replace && tests.file_id_replace.replace_kept_file_id === true ? 'kept the file id' : text(tests.file_id_replace && tests.file_id_replace.error, 'did not keep the file id')],
        ];
        rows.forEach(function (row) {
            const item = document.createElement('li');
            item.textContent = row[0] + ': ' + row[1];
            testList.appendChild(item);
        });
        testList.classList.remove('hidden');
    }

    button.addEventListener('click', async function () {
        button.disabled = true;
        status.classList.remove('hidden');
        status.textContent = 'Running diagnosis…';

        try {
            const response = await fetch(OC.generateUrl('/apps/secure_storage_diagnosis/run'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    requesttoken: OC.requestToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    scannerUrl: input.value.trim(),
                }),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || ('HTTP ' + response.status));
            }
            renderDashboard(data.dashboard || {});
            status.textContent = 'Diagnosis finished.';
        } catch (error) {
            status.textContent = 'Diagnosis failed: ' + (error && error.message ? error.message : String(error));
        } finally {
            button.disabled = false;
        }
    });
})();
