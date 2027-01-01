<?php

declare(strict_types=1);

// id: ADR-2026-12-27-gnn
// id: ADR-2026-12-27-kxf
// id: ADR-2026-12-28-gs8
// id: ADR-2026-12-27-4w8

require __DIR__ . '/stubs.php';
require dirname(__DIR__, 2) . '/secure_storage_diagnosis/lib/AppInfo/Application.php';
require dirname(__DIR__, 2) . '/secure_storage_diagnosis/lib/Service/StorageAppEvaluation.php';
require dirname(__DIR__, 2) . '/secure_storage_diagnosis/lib/Service/E2eeProbe.php';
require dirname(__DIR__, 2) . '/secure_storage_diagnosis/lib/Service/OutboundProbe.php';
require dirname(__DIR__, 2) . '/secure_storage_diagnosis/lib/Service/ReportExport.php';
require dirname(__DIR__, 2) . '/secure_storage_diagnosis/lib/Service/LastReport.php';
require dirname(__DIR__, 2) . '/secure_storage_diagnosis/lib/Service/SystemFacts.php';

use OCA\SecureStorageDiagnosis\Service\E2eeProbe;
use OCA\SecureStorageDiagnosis\Service\LastReport;
use OCA\SecureStorageDiagnosis\Service\OutboundProbe;
use OCA\SecureStorageDiagnosis\Service\ReportExport;
use OCA\SecureStorageDiagnosis\Service\StorageAppEvaluation;
use OCA\SecureStorageDiagnosis\Service\SystemFacts;
use OCP\App\IAppManager;
use OCP\Encryption\IManager;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IConfig;
use OCP\IUser;
use OCP\IUserManager;

$failures = 0;

function expect_true(bool $ok, string $message): void {
    global $failures;
    if ($ok) {
        echo "ok - $message\n";
        return;
    }
    $failures++;
    echo "not ok - $message\n";
}

function requirement(array $evaluation, string $id): array {
    foreach ($evaluation['requirements'] as $row) {
        if (($row['id'] ?? '') === $id) {
            return $row;
        }
    }
    return [];
}

function snapshotStatus(array $e2ee): array {
    return [
        'nextcloud_version' => '34.0.6',
        'php_version' => '8.5.13',
        'nextcloud_matches_target' => true,
        'php_matches_target' => true,
        'e2ee' => $e2ee,
        'primary_storage' => ['inferred_primary_storage' => 'local_or_home'],
    ];
}

function ranResults(array $extra = []): array {
    return array_merge([
        'ran' => true,
        'https_check' => ['reached' => true, 'url' => 'https://example.com/', 'status' => 200],
        'scanner_https_check' => ['configured' => false],
        'file_id_replace' => [
            'ran' => true,
            'replace_kept_file_id' => true,
            'content_updated' => true,
            'file_id_after_create' => 12,
            'file_id_after_replace' => 12,
        ],
    ], $extra);
}

$evaluation = new StorageAppEvaluation();
$instance = ['reached_at' => 'https://cloud.example/', 'reached_over_https' => true];

$notRun = $evaluation->evaluate(
    snapshotStatus([
        'installed' => true,
        'enabled' => true,
        'state' => 'enabled',
        'folder_count' => 0,
        'scan_complete' => false,
        'scan_ran' => false,
    ]),
    $instance,
    ranResults(),
);
$row = requirement($notRun, 'e2ee-folders');
expect_true(($row['status'] ?? '') === 'unknown', 'E2EE folders stay unknown until diagnosis runs');
expect_true(str_contains((string)($row['reason'] ?? ''), 'has not run'), 'settings-open E2EE wording says the folder scan has not run');

$incomplete = $evaluation->evaluate(
    snapshotStatus([
        'installed' => true,
        'enabled' => true,
        'state' => 'enabled',
        'folder_count' => 0,
        'scan_complete' => false,
        'scan_ran' => true,
    ]),
    $instance,
    ranResults(),
);
$row = requirement($incomplete, 'e2ee-folders');
expect_true(($row['status'] ?? '') === 'unknown', 'incomplete E2EE scan is unknown');

$disabled = $evaluation->evaluate(
    snapshotStatus([
        'installed' => true,
        'enabled' => false,
        'state' => 'disabled',
        'folder_count' => 0,
        'scan_complete' => true,
    ]),
    $instance,
    ranResults(),
);
$row = requirement($disabled, 'e2ee-folders');
expect_true(($row['status'] ?? '') === 'met', 'disabled E2EE with a complete scan is met');
expect_true(str_contains((string)($row['reason'] ?? ''), 'disabled'), 'disabled E2EE wording names disabled');
expect_true(str_contains((string)($row['reason'] ?? ''), 'not the same as absent'), 'disabled E2EE wording distinguishes absent');

$absent = $evaluation->evaluate(
    snapshotStatus([
        'installed' => false,
        'enabled' => false,
        'state' => 'absent',
        'folder_count' => 0,
        'scan_complete' => true,
    ]),
    $instance,
    ranResults(),
);
$row = requirement($absent, 'e2ee-folders');
expect_true(str_contains((string)($row['reason'] ?? ''), 'not installed'), 'absent E2EE wording names not installed');

$unchanged = $evaluation->evaluate(
    snapshotStatus([
        'installed' => false,
        'enabled' => false,
        'state' => 'absent',
        'folder_count' => 0,
        'scan_complete' => true,
    ]),
    $instance,
    ranResults([
        'file_id_replace' => [
            'ran' => true,
            'replace_kept_file_id' => true,
            'content_updated' => false,
            'file_id_after_create' => 12,
            'file_id_after_replace' => 12,
        ],
    ]),
);
$row = requirement($unchanged, 'file-id-replace');
expect_true(($row['status'] ?? '') === 'unknown', 'retained file id with unchanged bytes is unknown');

$httpFail = $evaluation->evaluate(
    snapshotStatus([
        'installed' => false,
        'enabled' => false,
        'state' => 'absent',
        'folder_count' => 0,
        'scan_complete' => true,
    ]),
    $instance,
    ranResults([
        'scanner_https_check' => [
            'configured' => true,
            'url' => 'https://scanner.example/',
            'authenticated' => true,
            'reached' => true,
            'ready' => false,
            'http_success' => false,
            'status' => 503,
        ],
    ]),
);
$row = requirement($httpFail, 'scanner-route');
expect_true(($row['status'] ?? '') === 'limitation', 'scanner HTTP 503 is not met');
expect_true(str_contains((string)($row['reason'] ?? ''), 'does not prove scanner readiness'), 'scanner HTTP failure wording rejects readiness');
expect_true(str_contains((string)($row['reason'] ?? ''), 'not a scan'), 'scanner wording says connectivity is not a scan');

$http4xx = $evaluation->evaluate(
    snapshotStatus([
        'installed' => false,
        'enabled' => false,
        'state' => 'absent',
        'folder_count' => 0,
        'scan_complete' => true,
    ]),
    $instance,
    ranResults([
        'scanner_https_check' => [
            'configured' => true,
            'url' => 'https://scanner.example/',
            'authenticated' => true,
            'reached' => true,
            'ready' => false,
            'http_success' => false,
            'status' => 404,
        ],
    ]),
);
$row = requirement($http4xx, 'scanner-route');
expect_true(($row['status'] ?? '') === 'limitation', 'scanner HTTP 404 is not met');
expect_true(str_contains((string)($row['reason'] ?? ''), 'HTTP 4xx counts as connectivity only'), 'scanner HTTP 4xx wording is connectivity only');

$httpOk = $evaluation->evaluate(
    snapshotStatus([
        'installed' => false,
        'enabled' => false,
        'state' => 'absent',
        'folder_count' => 0,
        'scan_complete' => true,
    ]),
    $instance,
    ranResults([
        'scanner_https_check' => [
            'configured' => true,
            'url' => 'https://scanner.example/',
            'authenticated' => true,
            'reached' => true,
            'ready' => true,
            'http_success' => true,
            'status' => 200,
        ],
    ]),
);
$row = requirement($httpOk, 'scanner-route');
expect_true(($row['status'] ?? '') === 'met', 'scanner HTTP 200 is met as readiness');
expect_true(str_contains((string)($row['reason'] ?? ''), 'HTTP 2xx counts as scanner readiness'), 'scanner HTTP 2xx wording names readiness');
expect_true(str_contains((string)($row['reason'] ?? ''), 'not a scan verdict'), 'scanner success is still not a scan');

$missingToken = $evaluation->evaluate(
    snapshotStatus([
        'installed' => false,
        'enabled' => false,
        'state' => 'absent',
        'folder_count' => 0,
        'scan_complete' => true,
    ]),
    $instance,
    ranResults([
        'scanner_https_check' => [
            'configured' => true,
            'url' => 'https://scanner.example/',
            'authenticated' => false,
            'reached' => false,
            'ready' => false,
            'error' => 'Scanner bearer token is required.',
        ],
    ]),
);
$row = requirement($missingToken, 'scanner-route');
expect_true(($row['status'] ?? '') === 'unknown', 'scanner URL without a bearer token is unknown');

final class FakeAppManager implements IAppManager {
    public function __construct(
        private array $installedVersions,
        private bool $enabled,
    ) {
    }

    public function getAppInstalledVersions(bool $onlyEnabled = false): array {
        if ($onlyEnabled) {
            return $this->enabled ? $this->installedVersions : [];
        }
        return $this->installedVersions;
    }

    public function isEnabledForAnyone(string $appId): bool {
        return $this->enabled && array_key_exists($appId, $this->installedVersions);
    }

    public function getAppVersion(string $appId, bool $useCache = true): string {
        return (string)($this->installedVersions[$appId] ?? '');
    }

    public function getInstalledApps() {
        return $this->enabled ? array_keys($this->installedVersions) : [];
    }
}

final class FakeUser implements IUser {
    public function __construct(private string $uid) {
    }

    public function getUID(): string {
        return $this->uid;
    }
}

class FakeUserManager implements IUserManager {
    public function __construct(private array $uids) {
    }

    public function callForAllUsers(callable $callback): void {
        foreach ($this->uids as $uid) {
            $callback(new FakeUser($uid));
        }
    }
}

final class FakeFolder implements Folder {
    public function __construct(
        private string $name,
        private array $children = [],
        private bool $encrypted = false,
        private bool $listFails = false,
    ) {
    }

    public function getName(): string {
        return $this->name;
    }

    public function getPath(): string {
        return '/' . $this->name;
    }

    public function getId(): ?int {
        return 1;
    }

    public function isEncrypted(): bool {
        return $this->encrypted;
    }

    public function getDirectoryListing(): array {
        if ($this->listFails) {
            throw new RuntimeException('list failed');
        }
        return $this->children;
    }
}

final class FakeRootFolder implements IRootFolder {
    public function __construct(private array $homes) {
    }

    public function getUserFolder(string $userId) {
        if (!isset($this->homes[$userId])) {
            throw new NotFoundException('missing home');
        }
        return $this->homes[$userId];
    }
}

$disabledProbe = new E2eeProbe(
    new FakeAppManager(['end_to_end_encryption' => '2.7.0'], false),
    new FakeRootFolder(['admin' => new FakeFolder('admin')]),
    new FakeUserManager(['admin']),
);
$disabledResult = $disabledProbe->run();
expect_true($disabledResult['installed'] === true, 'disabled E2EE app is still installed');
expect_true($disabledResult['enabled'] === false, 'disabled E2EE app is not enabled');
expect_true($disabledResult['state'] === 'disabled', 'disabled E2EE state is disabled');
expect_true($disabledResult['scan_ran'] === true, 'a diagnosis run records that the E2EE folder scan ran');

$countingUsers = new class(['admin']) extends FakeUserManager {
    public int $calls = 0;

    public function callForAllUsers(callable $callback): void {
        $this->calls++;
        parent::callForAllUsers($callback);
    }
};
$settingsOpenProbe = new E2eeProbe(
    new FakeAppManager(['end_to_end_encryption' => '2.7.0'], true),
    new FakeRootFolder(['admin' => new FakeFolder('admin')]),
    $countingUsers,
);
$settingsOpen = $settingsOpenProbe->readState();
expect_true($countingUsers->calls === 0, 'opening settings reads E2EE app state without walking user folders');
expect_true($settingsOpen['state'] === 'enabled', 'settings open still reports enabled E2EE');
expect_true($settingsOpen['scan_ran'] === false, 'settings open does not claim that the folder scan ran');
expect_true($settingsOpen['scan_complete'] === false, 'settings open leaves the folder scan incomplete');

$absentProbe = new E2eeProbe(
    new FakeAppManager([], false),
    new FakeRootFolder(['admin' => new FakeFolder('admin')]),
    new FakeUserManager(['admin']),
);
$absentResult = $absentProbe->run();
expect_true($absentResult['installed'] === false, 'missing E2EE app is not installed');
expect_true($absentResult['state'] === 'absent', 'missing E2EE state is absent');

$failedHome = new E2eeProbe(
    new FakeAppManager(['end_to_end_encryption' => '2.7.0'], true),
    new FakeRootFolder([]),
    new FakeUserManager(['admin']),
);
$failedHomeResult = $failedHome->run();
expect_true($failedHomeResult['scan_complete'] === false, 'missing user home makes the E2EE scan incomplete');
expect_true($failedHomeResult['folder_count'] === 0, 'missing user home lists no folders');

$listFail = new E2eeProbe(
    new FakeAppManager(['end_to_end_encryption' => '2.7.0'], true),
    new FakeRootFolder(['admin' => new FakeFolder('admin', [], false, true)]),
    new FakeUserManager(['admin']),
);
$listFailResult = $listFail->run();
expect_true($listFailResult['scan_complete'] === false, 'folder list failure makes the E2EE scan incomplete');

final class FakeConfig implements IConfig {
    /** @var array<string, string> */
    private array $appValues = [];

    /** @param array<string, mixed> $systemValues */
    public function __construct(
        private array $systemValues = [],
        array $appValues = [],
    ) {
        $this->appValues = $appValues;
    }

    public function getSystemValue(string $key, mixed $default = null): mixed {
        return array_key_exists($key, $this->systemValues) ? $this->systemValues[$key] : $default;
    }

    public function getSystemValueString(string $key, string $default = ''): string {
        $value = $this->getSystemValue($key, $default);
        return is_string($value) ? $value : $default;
    }

    public function getSystemValueBool(string $key, bool $default = false): bool {
        $value = $this->getSystemValue($key, $default);
        return is_bool($value) ? $value : $default;
    }

    public function getAppValue(string $app, string $key, string $default = ''): string {
        return $this->appValues[$app . '/' . $key] ?? $default;
    }

    public function setAppValue(string $app, string $key, string $value): void {
        $this->appValues[$app . '/' . $key] = $value;
    }

    public function deleteAppValue(string $app, string $key): void {
        unset($this->appValues[$app . '/' . $key]);
    }
}

final class FakeResponse implements IResponse {
    public function __construct(private int $status, private string $body = '') {
    }

    public function getStatusCode(): int {
        return $this->status;
    }

    public function getBody(): string {
        return $this->body;
    }
}

final class FakeClient implements IClient {
    /** @var list<array<string, mixed>> */
    public array $calls = [];

    public function __construct(private array $statusByUrl) {
    }

    public function get(string $url, array $options = []) {
        $this->calls[] = ['url' => $url, 'headers' => $options['headers'] ?? [], 'allow_redirects' => $options['allow_redirects'] ?? null];
        $status = $this->statusByUrl[$url] ?? 200;
        $body = str_contains($url, 'ipify') ? '{"ip":"203.0.113.10"}' : '';
        return new FakeResponse($status, $body);
    }
}

final class FakeClientService implements IClientService {
    public function __construct(private IClient $client) {
    }

    public function newClient() {
        return $this->client;
    }
}

$exampleToken = 'example-scanner-token';
$failClient = new FakeClient([
    'https://scanner.example/' => 503,
    'https://example.com/' => 200,
    'http://example.com/' => 200,
    'https://example.com:8443/' => 200,
    'https://api.ipify.org?format=json' => 200,
]);
$outbound = new OutboundProbe(
    new FakeClientService($failClient),
    new FakeConfig(),
);
$scanFail = $outbound->run('https://scanner.example/', $exampleToken);
$scanner = $scanFail['outbound_https_443']['scanner_probe'];
expect_true(($scanner['reached'] ?? false) === true, 'HTTP 503 still counts as connectivity');
expect_true(($scanner['ready'] ?? true) === false, 'HTTP 503 is not scanner readiness');
expect_true(($scanFail['outbound_https_443']['scanner_route_proven'] ?? true) === false, 'HTTP 503 does not prove the scanner route');
expect_true(!str_contains(json_encode($scanFail), $exampleToken), 'scanner token is not written into the diagnosis report');

$client4xx = new FakeClient([
    'https://scanner.example/' => 404,
    'https://example.com/' => 200,
    'http://example.com/' => 200,
    'https://example.com:8443/' => 200,
    'https://api.ipify.org?format=json' => 200,
]);
$outbound4xx = new OutboundProbe(new FakeClientService($client4xx), new FakeConfig());
$scan4xx = $outbound4xx->run('https://scanner.example/', $exampleToken);
expect_true(($scan4xx['outbound_https_443']['scanner_probe']['reached'] ?? false) === true, 'HTTP 404 counts as connectivity');
expect_true(($scan4xx['outbound_https_443']['scanner_probe']['ready'] ?? true) === false, 'HTTP 404 is not scanner readiness');

$localUrlClient = new FakeClient([
    'https://example.com/' => 200,
    'http://example.com/' => 200,
    'https://example.com:8443/' => 200,
    'https://api.ipify.org?format=json' => 200,
]);
$localUrlProbe = new OutboundProbe(new FakeClientService($localUrlClient), new FakeConfig());
$scanLocal = $localUrlProbe->run('https://127.0.0.1/', $exampleToken);
expect_true(($scanLocal['outbound_https_443']['scanner_probe']['reached'] ?? true) === false, 'loopback scanner URL is not reached');
expect_true(($scanLocal['outbound_https_443']['scanner_probe']['error'] ?? '') === 'Scanner URL host is not a public address.', 'loopback scanner URL is rejected');
$localRequested = false;
foreach ($localUrlClient->calls as $call) {
    if (($call['url'] ?? '') === 'https://127.0.0.1/') {
        $localRequested = true;
    }
}
expect_true($localRequested === false, 'loopback scanner URL sends no request');

$userinfoProbe = new OutboundProbe(
    new FakeClientService(new FakeClient([
        'https://example.com/' => 200,
        'http://example.com/' => 200,
        'https://example.com:8443/' => 200,
        'https://api.ipify.org?format=json' => 200,
    ])),
    new FakeConfig(),
);
$scanUserinfo = $userinfoProbe->run('https://user:pass@scanner.example/', $exampleToken);
expect_true(($scanUserinfo['outbound_https_443']['scanner_probe']['error'] ?? '') === 'Scanner URL must not contain userinfo.', 'scanner URL with userinfo is rejected');

$missingTokenProbe = new OutboundProbe(
    new FakeClientService(new FakeClient([
        'https://example.com/' => 200,
        'http://example.com/' => 200,
        'https://example.com:8443/' => 200,
        'https://api.ipify.org?format=json' => 200,
    ])),
    new FakeConfig(),
);
$scanNoToken = $missingTokenProbe->run('https://scanner.example/');
expect_true(($scanNoToken['outbound_https_443']['scanner_probe']['authenticated'] ?? true) === false, 'scanner probe without a token is not authenticated');
expect_true(($scanNoToken['outbound_https_443']['scanner_probe']['ready'] ?? true) === false, 'scanner probe without a token is not ready');

$okClient = new FakeClient([
    'https://scanner.example/' => 200,
    'https://example.com/' => 200,
    'http://example.com/' => 200,
    'https://example.com:8443/' => 200,
    'https://api.ipify.org?format=json' => 200,
]);
$outboundOk = new OutboundProbe(
    new FakeClientService($okClient),
    new FakeConfig(),
);
$scanOk = $outboundOk->run('https://scanner.example/', $exampleToken);
expect_true(($scanOk['outbound_https_443']['scanner_probe']['ready'] ?? false) === true, 'HTTP 200 marks scanner URL ready');
expect_true(($scanOk['outbound_https_443']['scanner_probe']['authenticated'] ?? false) === true, 'scanner probe with a token is authenticated');
expect_true(str_contains((string)$scanOk['outbound_https_443']['note'], 'not a scan'), 'outbound note says connectivity is not a scan');
$scannerCall = null;
foreach ($okClient->calls as $call) {
    if (($call['url'] ?? '') === 'https://scanner.example/') {
        $scannerCall = $call;
    }
}
expect_true(is_array($scannerCall), 'authenticated scanner probe sends a request');
expect_true(($scannerCall['headers']['Authorization'] ?? '') === 'Bearer ' . $exampleToken, 'scanner probe sends a bearer token');
expect_true(($scannerCall['allow_redirects'] ?? true) === false, 'scanner probe does not follow redirects');
expect_true(!str_contains(json_encode($scanOk), $exampleToken), 'successful scanner report does not contain the token');

$export = new ReportExport();
$dirtyReport = [
    'generated_at' => '2026-12-28T00:00:00+00:00',
    'scannerToken' => $exampleToken,
    'checks' => [
        'outbound' => [
            'scanner_token' => $exampleToken,
            'Authorization' => 'Bearer ' . $exampleToken,
            'scanner_probe' => [
                'authenticated' => true,
                'token' => $exampleToken,
            ],
        ],
    ],
    'dashboard' => [
        'test_results' => [
            'ran' => true,
        ],
    ],
];
$encoded = $export->encode($dirtyReport);
expect_true(!str_contains($encoded, $exampleToken), 'JSON export does not contain the scanner bearer token');
expect_true(!str_contains($encoded, 'scannerToken'), 'JSON export drops the scannerToken field');
expect_true(!str_contains($encoded, 'scanner_token'), 'JSON export drops the scanner_token field');
expect_true(str_contains($encoded, '"authenticated": true'), 'JSON export keeps non-secret scanner facts');
expect_true($export::FILENAME === 'secure-storage-diagnosis-report.json', 'JSON export uses the diagnosis report file name');

$emptyExport = $export->encode([
    'checks' => [
        'ran' => false,
        'note' => 'Run diagnosis to collect test results, including the HTTPS check.',
    ],
    'dashboard' => [
        'test_results' => [
            'ran' => false,
        ],
    ],
]);
expect_true(str_contains($emptyExport, '"ran": false'), 'JSON export before a run marks the checks as not run');

$store = new FakeConfig();
$lastReport = new LastReport($store);
expect_true($lastReport->read() === null, 'JSON export has no stored report before a run');
$lastReport->save($export->withoutSecrets($dirtyReport));
$stored = $lastReport->read();
expect_true(is_array($stored), 'a diagnosis run stores the last report');
expect_true(!str_contains((string)json_encode($stored), $exampleToken), 'the stored report does not contain the scanner bearer token');
$lastReport->clear();
expect_true($lastReport->read() === null, 'clearing the last report removes the stored diagnosis report');

final class FakeFactsAppManager implements IAppManager {
    public function __construct(
        private array $installedVersions,
        private array $enabledApps,
    ) {
    }

    public function getAppInstalledVersions(bool $onlyEnabled = false): array {
        if ($onlyEnabled) {
            $enabled = [];
            foreach ($this->installedVersions as $appId => $version) {
                if (in_array($appId, $this->enabledApps, true)) {
                    $enabled[$appId] = $version;
                }
            }
            return $enabled;
        }
        return $this->installedVersions;
    }

    public function isEnabledForAnyone(string $appId): bool {
        return in_array($appId, $this->enabledApps, true);
    }

    public function getAppVersion(string $appId, bool $useCache = true): string {
        return (string)($this->installedVersions[$appId] ?? '');
    }

    public function getInstalledApps() {
        return $this->enabledApps;
    }
}

final class FakeEncryptionManager implements IManager {
    public function __construct(private bool $enabled) {
    }

    public function isEnabled(): bool {
        return $this->enabled;
    }
}

$customAppsDir = sys_get_temp_dir() . '/secure-storage-diagnosis-custom-apps-' . bin2hex(random_bytes(4));
mkdir($customAppsDir);
$secretPassword = 'example-redis-password';
$secretDataDir = '/var/nc-data-secret';
$factsConfig = new FakeConfig(
    [
        'filelocking.enabled' => true,
        'memcache.locking' => '\\OC\\Memcache\\Redis',
        'apps_paths' => [
            ['path' => '/var/www/html/apps', 'url' => '/apps', 'writable' => false],
            ['path' => $customAppsDir, 'url' => '/custom_apps', 'writable' => true],
        ],
        'redis' => ['host' => 'redis.example', 'password' => $secretPassword],
        'datadirectory' => $secretDataDir,
        'dbpassword' => 'example-db-password',
    ],
    [
        'core/backgroundjobs_mode' => 'cron',
        'core/lastcron' => '1766900000',
    ],
);
$facts = new SystemFacts(
    $factsConfig,
    new FakeFactsAppManager(
        [
            'encryption' => '2.20.0',
            'files_external' => '1.24.0',
        ],
        [],
    ),
    new FakeEncryptionManager(false),
);
$collected = $facts->collect();
$encodedFacts = (string)json_encode($collected);
function configuredIni(string $key): ?string {
    $configured = get_cfg_var($key);
    if (is_string($configured) && $configured !== '') {
        return $configured;
    }
    $value = ini_get($key);
    return ($value === false || $value === '') ? null : $value;
}
expect_true(($collected['php_limits']['memory_limit'] ?? null) === configuredIni('memory_limit'), 'system facts include PHP memory_limit');
expect_true(($collected['php_limits']['max_execution_time'] ?? null) === configuredIni('max_execution_time'), 'system facts include PHP max_execution_time');
expect_true(($collected['php_limits']['upload_max_filesize'] ?? null) === configuredIni('upload_max_filesize'), 'system facts include PHP upload_max_filesize');
expect_true(($collected['php_limits']['post_max_size'] ?? null) === configuredIni('post_max_size'), 'system facts include PHP post_max_size');
expect_true(($collected['background_jobs']['mode'] ?? '') === 'cron', 'system facts include cron background-job mode');
expect_true(($collected['server_side_encryption']['state'] ?? '') === 'off', 'system facts report server-side encryption off');
expect_true(($collected['file_locking']['enabled'] ?? null) === true, 'system facts report file locking on');
expect_true(($collected['file_locking']['memcache_locking'] ?? '') === '\\OC\\Memcache\\Redis', 'system facts include the locking memcache class');
expect_true(($collected['apps']['encryption']['state'] ?? '') === 'disabled', 'system facts report the encryption app disabled');
expect_true(($collected['apps']['files_external']['state'] ?? '') === 'disabled', 'system facts report files_external disabled');
expect_true(($collected['apps']['files_antivirus']['state'] ?? '') === 'absent', 'system facts report the official antivirus app absent');
expect_true(($collected['custom_apps']['writable'] ?? null) === true, 'system facts report custom_apps writable');
expect_true(($collected['not_measured']['administration_overview_upload_limit'] ?? true) === false, 'system facts do not claim the administration-overview upload limit was measured');
expect_true(($collected['not_measured']['proxy_body_limit'] ?? true) === false, 'system facts do not claim a proxy body limit was measured');
expect_true(!str_contains($encodedFacts, $secretPassword), 'system facts do not contain the Redis password');
expect_true(!str_contains($encodedFacts, $secretDataDir), 'system facts do not contain the data directory');
expect_true(!str_contains($encodedFacts, 'example-db-password'), 'system facts do not contain the database password');
expect_true(!array_key_exists('redis', $collected), 'system facts do not dump Redis config');
expect_true(!array_key_exists('datadirectory', $collected), 'system facts do not dump the data directory');

$secretExport = $export->encode([
    'system_facts' => $collected,
    'dbpassword' => 'example-db-password',
    'datadirectory' => $secretDataDir,
    'redis' => ['password' => $secretPassword],
    'dashboard' => ['system_facts' => $collected],
]);
expect_true(str_contains($secretExport, '"memory_limit"'), 'JSON export includes system facts');
expect_true(!str_contains($secretExport, 'example-db-password'), 'JSON export drops the database password');
expect_true(!str_contains($secretExport, $secretDataDir), 'JSON export drops the data directory');
expect_true(!str_contains($secretExport, $secretPassword), 'JSON export drops the Redis password');
rmdir($customAppsDir);

if ($failures > 0) {
    fwrite(STDERR, "php tests failed: $failures\n");
    exit(1);
}
echo "php tests passed\n";
