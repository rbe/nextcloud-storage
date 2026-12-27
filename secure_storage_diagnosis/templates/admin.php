<?php
declare(strict_types=1);
?>
<div id="secure-storage-diagnosis" class="section">
    <h2>Secure Storage Diagnosis</h2>
    <p class="settings-hint">
        This app checks Storage Share facts from inside this instance. It is not the storage app.
        Give the user HTTPS scanner URL on port 443 to prove that route. A generic HTTPS 443 probe does not prove the scanner route.
    </p>
    <p>
        <label for="secure-storage-diagnosis-scanner">Scanner URL (HTTPS, port 443)</label><br>
        <input type="url" id="secure-storage-diagnosis-scanner" name="scannerUrl" placeholder="https://scanner.example:443/health" size="60">
    </p>
    <p>
        <button type="button" id="secure-storage-diagnosis-run" class="primary">Run diagnosis</button>
    </p>
    <p id="secure-storage-diagnosis-status" class="hidden"></p>
    <pre id="secure-storage-diagnosis-report" class="hidden"></pre>
</div>
