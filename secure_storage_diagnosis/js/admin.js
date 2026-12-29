(function () {
    const button = document.getElementById('secure-storage-diagnosis-run');
    const exportButton = document.getElementById('secure-storage-diagnosis-export');
    const input = document.getElementById('secure-storage-diagnosis-scanner');
    const tokenInput = document.getElementById('secure-storage-diagnosis-scanner-token');
    const status = document.getElementById('secure-storage-diagnosis-status');
    const httpsCheck = document.getElementById('secure-storage-diagnosis-https-check');
    const instanceUrl = document.getElementById('secure-storage-diagnosis-instance-url');
    const httpsUrl = document.getElementById('secure-storage-diagnosis-https-url');
    const scannerUrlNode = document.getElementById('secure-storage-diagnosis-scanner-url');
    const scannerCheck = document.getElementById('secure-storage-diagnosis-scanner-check');
    const fileIdNode = document.getElementById('secure-storage-diagnosis-file-id');
    const fileIdProbe = document.getElementById('secure-storage-diagnosis-probe');
    const evaluationNode = document.getElementById('secure-storage-diagnosis-evaluation');
    const requirementsNode = document.getElementById('secure-storage-diagnosis-requirements');
    if (!button || !exportButton || !input || !tokenInput || !status || !httpsCheck || !instanceUrl || !httpsUrl || !scannerUrlNode || !scannerCheck || !fileIdNode || !evaluationNode || !requirementsNode) {
        return;
    }

    function text(value, fallback) {
        if (value === null || value === undefined || value === '') {
            return fallback;
        }
        return String(value);
    }

    function statusLabel(value) {
        if (value === 'met') {
            return 'Met';
        }
        if (value === 'limitation') {
            return 'Limitation';
        }
        return 'Unknown';
    }

    function renderRequirements(requirements) {
        requirementsNode.replaceChildren();
        (requirements || []).forEach(function (requirement) {
            const item = document.createElement('li');
            item.className = 'secure-storage-diagnosis-requirement';

            const head = document.createElement('div');
            head.className = 'secure-storage-diagnosis-requirement-head';
            const title = document.createElement('strong');
            title.textContent = text(requirement.title, '');
            const badge = document.createElement('span');
            const statusValue = text(requirement.status, 'unknown');
            badge.className = 'secure-storage-diagnosis-status secure-storage-diagnosis-status-' + statusValue;
            badge.textContent = statusLabel(statusValue);
            head.appendChild(title);
            head.appendChild(badge);

            const reason = document.createElement('p');
            reason.textContent = text(requirement.reason, '');
            const next = document.createElement('p');
            next.className = 'settings-hint';
            next.textContent = 'Next step: ' + text(requirement.next_step, '');

            item.appendChild(head);
            item.appendChild(reason);
            item.appendChild(next);
            requirementsNode.appendChild(item);
        });
    }

    function appFactLabel(apps, appId) {
        const row = (apps && apps[appId]) || {};
        if (row.state === 'enabled' || row.enabled) {
            return 'Enabled';
        }
        if (row.state === 'disabled' || row.installed) {
            return 'Installed and disabled';
        }
        if (row.state === 'absent' || row.installed === false) {
            return 'Not installed';
        }
        return 'Unknown';
    }

    function renderSystemFacts(facts) {
        const phpLimits = facts.php_limits || {};
        const backgroundJobs = facts.background_jobs || {};
        const sse = facts.server_side_encryption || {};
        const locking = facts.file_locking || {};
        const apps = facts.apps || {};
        const customApps = facts.custom_apps || {};
        const notMeasured = facts.not_measured || {};
        const set = function (id, value, fallback) {
            const node = document.getElementById(id);
            if (node) {
                node.textContent = text(value, fallback);
            }
        };
        set('secure-storage-diagnosis-memory-limit', phpLimits.memory_limit, 'Unknown');
        set('secure-storage-diagnosis-max-execution-time', phpLimits.max_execution_time, 'Unknown');
        set('secure-storage-diagnosis-upload-max-filesize', phpLimits.upload_max_filesize, 'Unknown');
        set('secure-storage-diagnosis-post-max-size', phpLimits.post_max_size, 'Unknown');
        set('secure-storage-diagnosis-background-jobs', backgroundJobs.mode, 'Unknown');
        set('secure-storage-diagnosis-sse', sse.state, 'Unknown');
        set('secure-storage-diagnosis-file-locking', locking.enabled === true ? 'Yes' : (locking.enabled === false ? 'No' : 'Unknown'), 'Unknown');
        set('secure-storage-diagnosis-locking-memcache', locking.memcache_locking, 'Unknown');
        set('secure-storage-diagnosis-app-encryption', appFactLabel(apps, 'encryption'), 'Unknown');
        set('secure-storage-diagnosis-app-files-external', appFactLabel(apps, 'files_external'), 'Unknown');
        set('secure-storage-diagnosis-app-antivirus', appFactLabel(apps, 'files_antivirus'), 'Unknown');
        set('secure-storage-diagnosis-custom-apps', customApps.state, 'Unknown');
        set('secure-storage-diagnosis-unmeasured-limits', notMeasured.note, 'The administration-overview upload limit and any proxy body limit were not measured.');
    }

    function renderDashboard(dashboard) {
        const system = dashboard.system_status || {};
        const evaluation = dashboard.storage_app_evaluation || {};
        const urls = dashboard.instance_url || {};
        const tests = dashboard.test_results || {};
        const e2ee = system.e2ee || {};
        const storage = system.primary_storage || {};
        renderSystemFacts(dashboard.system_facts || {});

        const nc = document.getElementById('secure-storage-diagnosis-nc-version');
        const php = document.getElementById('secure-storage-diagnosis-php-version');
        const e2eeNode = document.getElementById('secure-storage-diagnosis-e2ee');
        const storageNode = document.getElementById('secure-storage-diagnosis-storage');
        if (nc) {
            nc.textContent = text(system.nextcloud_version, '');
        }
        if (php) {
            php.textContent = text(system.php_version, '');
        }
        if (e2eeNode) {
            let e2eeLabel = 'Unknown';
            if (e2ee.state === 'enabled' || e2ee.enabled) {
                e2eeLabel = 'Enabled';
            } else if (e2ee.state === 'disabled' || e2ee.installed) {
                e2eeLabel = 'Installed and disabled';
            } else if (e2ee.state === 'absent' || e2ee.installed === false) {
                e2eeLabel = 'Not installed';
            }
            if (e2ee.scan_complete === false) {
                e2eeLabel += '; folder scan incomplete';
            }
            e2eeNode.textContent = e2eeLabel;
        }
        if (storageNode) {
            storageNode.textContent = text(storage.storage_label, 'Unknown storage');
        }
        evaluationNode.textContent = text(evaluation.summary, 'The storage app is not built yet. This dashboard does not report a pass for it.');
        renderRequirements(evaluation.requirements || []);
        fileIdNode.textContent = text(tests.file_id_replace && tests.file_id_replace.reason, 'Unknown. No verified replacement.');
        instanceUrl.textContent = text(urls.reached_at || tests.instance_url, 'unknown');
        httpsUrl.textContent = text(urls.https_url || tests.https_url, 'This instance is not reached over HTTPS.');

        if (!tests.ran) {
            httpsCheck.textContent = 'Not run yet.';
            scannerUrlNode.textContent = 'Not given.';
            scannerCheck.textContent = 'Not run yet.';
            return;
        }

        const check = tests.https_check || {};
        const reached = check.reached === true ? 'Reached' : 'Not reached';
        httpsCheck.textContent = reached + (check.status ? ' (HTTP ' + check.status + ')' : '') + (check.url ? ' at ' + check.url : '');

        const scanner = tests.scanner_https_check || {};
        scannerUrlNode.textContent = text(tests.scanner_https_url || scanner.url, 'Not given.');
        if (scanner.configured === true) {
            let scannerReached = 'Not reached';
            if (scanner.ready === true) {
                scannerReached = 'Ready';
            } else if (scanner.reached === true) {
                scannerReached = 'Reached, not ready';
            }
            scannerCheck.textContent = scannerReached + (scanner.status ? ' (HTTP ' + scanner.status + ')' : '') + (scanner.url ? ' at ' + scanner.url : '') + '. HTTP 2xx is readiness. HTTP 4xx is connectivity only. This is not a scan.';
        } else {
            scannerCheck.textContent = 'Not run. No scanner URL was given.';
        }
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
                    scannerToken: tokenInput.value,
                    fileIdProbe: fileIdProbe && fileIdProbe.checked === true,
                }),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || ('HTTP ' + response.status));
            }
            renderDashboard(data.dashboard || {});
            const result = data.checks && data.checks.file_id_replace;
            status.textContent = result && result.status === 'failed'
                ? 'File-ID test failed: ' + result.reason
                : 'Diagnosis finished.';
        } catch (error) {
            status.textContent = 'Diagnosis failed: ' + (error && error.message ? error.message : String(error));
        } finally {
            if (fileIdProbe) {
                fileIdProbe.checked = false;
            }
            button.disabled = false;
        }
    });

    exportButton.addEventListener('click', function () {
        window.location.href = OC.generateUrl('/apps/secure_storage_diagnosis/export');
    });
})();
