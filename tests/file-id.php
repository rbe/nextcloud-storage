<?php

declare(strict_types=1);

// id: ADR-2026-12-27-735
// id: ADR-2026-12-27-gnn
// id: ADR-2026-12-27-j2b

use OCA\SecureStorageDiagnosis\Controller\DiagnosisController;
use OCA\SecureStorageDiagnosis\Service\StorageAppEvaluation;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Files\Events\Node\BeforeNodeCreatedEvent;
use OCP\Files\Events\Node\BeforeNodeDeletedEvent;
use OCP\Files\Events\Node\BeforeNodeWrittenEvent;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Server;

function check(bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function requirement(array $dashboard): array {
    $rows = $dashboard['storage_app_evaluation']['requirements'];
    return array_column($rows, null, 'id')['file-id-replace'];
}

function checkSkipped(array $report): void {
    $result = $report['checks']['file_id_replace'];
    check($result['ran'] === false && $result['status'] === 'skipped', 'Expected a skipped probe');
    check($result['replace_kept_file_id'] === null && $result['content_updated'] === null, 'Invented a result');
    check(!isset($result['user_id']) && !isset($result['path']), 'Selected a target');
    $dashboard = $report['dashboard'];
    check($dashboard['test_results']['file_id_replace'] === $result, 'Dashboard differs from report');
    $row = requirement($dashboard);
    check($row['status'] === 'unknown' && $row['reason'] === $result['reason'], 'Misleading suitability');
    check(str_contains($row['reason'], 'Skipped') && !str_contains($row['next_step'], 'Run diagnosis'), 'Misleading guidance');
}

// A real replacement is useful as a control only in this disposable instance.
function checkReplacement(Folder $home): void {
    $name = bin2hex(random_bytes(16));
    $created = $home->newFile($name, 'original');
    $before = $created->getId();
    check(is_int($before) && $before > 0 && $created->getContent() === 'original', 'Invalid control file');
    $created->putContent('replacement');
    $reloaded = $home->get($name);
    $after = $reloaded->getId();
    check($reloaded->getContent() === 'replacement' && $before === $after, 'Control replacement changed ID or lost bytes');
    echo "Disposable replacement: bytes verified, ID $before -> $after\n";

    $result = [
        'ran' => true,
        'file_id_after_create' => $before,
        'file_id_after_replace' => $after,
        'replace_kept_file_id' => true,
        'content_updated' => true,
    ];
    $evaluation = new StorageAppEvaluation();
    $status = static function (array $probe) use ($evaluation): string {
        $rows = $evaluation->evaluate([], [], ['ran' => true, 'file_id_replace' => $probe]);
        return requirement(['storage_app_evaluation' => $rows])['status'];
    };
    check($status($result) === 'met', 'Verified evidence ignored');
    $changed = ['file_id_after_replace' => $after + 1, 'replace_kept_file_id' => false] + $result;
    check($status($changed) === 'limitation', 'Changed ID ignored');
    foreach (['content_updated' => false, 'file_id_after_create' => null, 'file_id_after_replace' => $after + 1] as $field => $value) {
        check($status([$field => $value] + $result) === 'unknown', "Unverified $field accepted");
    }
}

const LEGACY = 'SecureStorageDiagnosisProbe';

function snapshot(Folder $admin, Folder $file, Folder $empty): array {
    check(!$empty->nodeExists(LEGACY), 'Probe created the old path');
    $folder = $admin->get(LEGACY);
    $nodes = [$folder->get('replace-probe.txt'), $folder->get('nested/keep.txt'), $file->get(LEGACY)];
    $snapshot = [$folder->getId()];
    foreach ($nodes as $node) {
        $snapshot[] = [$node->getId(), $node->getContent()];
    }
    return $snapshot;
}

check(PHP_SAPI === 'cli' && getcwd() === '/tmp/file-id-instance', 'Use make integration');
define('OC_CONSOLE', true);
require '/tmp/file-id-instance/lib/base.php';
$root = Server::get(IRootFolder::class);
$admin = $root->getUserFolder('fixture-admin');
$file = $root->getUserFolder('fixture-file');
$empty = $root->getUserFolder('fixture-empty');

if ($argv[1] === 'seed') {
    $folder = $admin->newFolder(LEGACY);
    $folder->newFile('replace-probe.txt', 'unrelated document');
    $folder->newFolder('nested')->newFile('keep.txt', 'nested document');
    $file->newFile(LEGACY, 'ordinary file');

    // Also detect transient writes that leave no trace in the final snapshot.
    $events = [];
    foreach ([BeforeNodeCreatedEvent::class, BeforeNodeWrittenEvent::class, BeforeNodeDeletedEvent::class] as $type) {
        Server::get(IEventDispatcher::class)->addListener($type, static function ($event) use (&$events): void {
            $events[] = $event::class;
        });
    }
    checkReplacement($admin);
    check(in_array(BeforeNodeWrittenEvent::class, $events, true), 'Control did not trigger write detection');
    $events = [];
    file_put_contents('/tmp/before.json', json_encode(snapshot($admin, $file, $empty), JSON_THROW_ON_ERROR));

    Server::get(IUserSession::class)->setUser(Server::get(IUserManager::class)->get('fixture-admin'));
    $controller = Server::get(DiagnosisController::class);
    $dashboard = $controller->dashboard()->getData();
    check($dashboard['test_results']['file_id_replace']['status'] === 'skipped', 'Initial check not skipped');
    $initial = requirement($dashboard);
    check($initial['status'] === 'unknown' && str_contains($initial['reason'], 'Skipped'), 'Initial dashboard promises a probe');
    checkSkipped($controller->run()->getData());
    check($events === [], 'Unexpected Files API operations: ' . implode(', ', $events));
    echo "Admin dashboard and diagnosis: skipped / unknown, no create, write or delete events\n";
} else {
    check($argv[1] === 'verify', 'Invalid test phase');
    foreach (['default', 'file', 'empty', 'missing'] as $case) {
        checkSkipped(json_decode(file_get_contents("/tmp/$case.json"), true, flags: JSON_THROW_ON_ERROR));
        echo "OCC $case: skipped / unknown\n";
    }
    $before = json_decode(file_get_contents('/tmp/before.json'), true, flags: JSON_THROW_ON_ERROR);
    check(snapshot($admin, $file, $empty) === $before, 'Diagnosis changed pre-existing IDs or bytes');
    echo "Existing folder, nested files and plain file unchanged; absent path still absent\n";
}
