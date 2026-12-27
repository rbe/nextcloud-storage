<?php
declare(strict_types=1);
?>
<div id="share-diagnosis" class="section">
    <h2>Secure Storage Diagnosis</h2>
    <p class="settings-hint">
        This app checks Storage Share facts from inside this instance. It is not the storage app.
        Give the user HTTPS scanner URL on port 443 to prove that route. A generic HTTPS 443 probe does not prove the scanner route.
    </p>
    <p>
        <label for="share-diagnosis-scanner">Scanner URL (HTTPS, port 443)</label><br>
        <input type="url" id="share-diagnosis-scanner" name="scannerUrl" placeholder="https://scanner.example:443/health" size="60">
    </p>
    <p>
        <button type="button" id="share-diagnosis-run" class="primary">Run diagnosis</button>
    </p>
    <p id="share-diagnosis-status" class="hidden"></p>
    <pre id="share-diagnosis-report" class="hidden"></pre>
</div>
