(function () {
    const button = document.getElementById('share-diagnosis-run');
    const input = document.getElementById('share-diagnosis-scanner');
    const status = document.getElementById('share-diagnosis-status');
    const report = document.getElementById('share-diagnosis-report');
    if (!button || !input || !status || !report) {
        return;
    }

    button.addEventListener('click', async function () {
        button.disabled = true;
        status.classList.remove('hidden');
        status.textContent = 'Running diagnosis…';
        report.classList.add('hidden');
        report.textContent = '';

        try {
            const response = await fetch(OC.generateUrl('/apps/share_diagnosis/run'), {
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
            status.textContent = 'Diagnosis finished.';
            report.textContent = JSON.stringify(data, null, 2);
            report.classList.remove('hidden');
        } catch (error) {
            status.textContent = 'Diagnosis failed: ' + (error && error.message ? error.message : String(error));
        } finally {
            button.disabled = false;
        }
    });
})();
