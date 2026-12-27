<?php

declare(strict_types=1);

// id: ADR-2026-12-27-735
// id: ADR-2026-12-27-gnn
// id: ADR-2026-12-27-j2b

use OCA\SecureStorageDiagnosis\AppInfo\Application;
use OCA\SecureStorageDiagnosis\Command\RunDiagnosisCommand;
use OCA\SecureStorageDiagnosis\Controller\DiagnosisController;
use OCA\SecureStorageDiagnosis\Service\FileIdProbe;
use OCP\App\IAppManager;
use OCP\EventDispatcher\GenericEvent;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Files\AppData\IAppDataFactory;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Lock\ILockingProvider;
use OCP\Security\ISecureRandom;
use OCP\Server;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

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

function appFolder(): Folder {
    $root = Server::get(IRootFolder::class);
    return $root->get($root->getAppDataDirectoryName() . '/' . Application::APP_ID);
}

function prefix(): string {
    return Application::APP_ID . '-' . Server::get(IAppManager::class)->getAppVersion(Application::APP_ID) . '-file-id-';
}

function checkReplacement(array $report): void {
    $result = $report['checks']['file_id_replace'];
    check($result['status'] === 'completed' && $result['ran'] === true, $result['reason']);
    check($result['target'] === 'appdata' && str_starts_with($result['name'], prefix()), 'Incorrect target or version');
    $id = $result['file_id_after_create'];
    check($id > 0 && $id === $result['file_id_after_replace'] && $result['replace_kept_file_id'], 'ID changed');
    check($result['content_updated'] && $result['cleanup_verified'], 'Bytes or cleanup not verified');
    check(!appFolder()->nodeExists($result['name']), 'Test file left behind');
    check($report['dashboard']['test_results']['file_id_replace'] === $result, 'Dashboard differs from report');
    check(requirement($report['dashboard'])['status'] === 'unknown', 'Inferred user-home support');
    echo "Private app data: bytes verified, ID $id retained, file removed\n";
}

function checkCollisions(): void {
    $random = new class implements ISecureRandom {
        public string $digit = 'a';
        public function generate(int $length, string $characters = ''): string {
            return str_repeat($this->digit, $length);
        }
    };
    $probe = new FileIdProbe(
        Server::get(IAppManager::class),
        Server::get(IAppDataFactory::class),
        Server::get(IRootFolder::class),
        Server::get(ILockingProvider::class),
        $random,
    );
    $folder = appFolder();
    foreach (['a', 'b'] as $digit) {
        $random->digit = $digit;
        $name = prefix() . $random->generate(32) . '.txt';
        if ($digit === 'a') {
            $existing = $folder->newFile($name, 'keep');
        } else {
            $existing = $folder->newFolder($name);
            $existing->newFile('nested.txt', 'keep');
        }
        $id = $existing->getId();
        $result = $probe->run(true);
        check(!$result['ran'] && $result['status'] === 'failed' && str_contains($result['reason'], 'already exists'), 'No collision error');
        $reloaded = $folder->get($name);
        check($reloaded->getId() === $id, 'Existing node replaced');
        $file = $reloaded instanceof Folder ? $reloaded->get('nested.txt') : $reloaded;
        check($file->getContent() === 'keep', 'Collision overwrote content');
    }
    echo "Existing file and folder: failed with message, IDs and bytes unchanged\n";
}

function checkBusyProbe(): void {
    $locks = Server::get(ILockingProvider::class);
    $key = Application::APP_ID . '/file-id-probe';
    $locks->acquireLock($key, ILockingProvider::LOCK_EXCLUSIVE);
    try {
        $output = new BufferedOutput();
        $exit = Server::get(RunDiagnosisCommand::class)->run(new ArrayInput(['--file-id-probe' => true]), $output);
        $report = json_decode($output->fetch(), true, flags: JSON_THROW_ON_ERROR);
        $result = $report['checks']['file_id_replace'];
        check($exit === 1 && $result['status'] === 'failed' && !$result['ran'], 'Concurrent run did not fail');
        check(str_contains($result['reason'], 'lock') && requirement($report['dashboard'])['reason'] === $result['reason'], 'Lock error hidden');
        check($locks->isLocked($key, ILockingProvider::LOCK_EXCLUSIVE), 'Released another run’s lock');
    } finally {
        $locks->releaseLock($key, ILockingProvider::LOCK_EXCLUSIVE);
    }
    echo "Concurrent run: OCC exited 1 and preserved the active lock\n";
}

function checkCleanupFaults(): void {
    $dispatcher = Server::get(IEventDispatcher::class);
    $probe = Server::get(FileIdProbe::class);
    $folder = appFolder();
    foreach (['exception', 'edit', 'move'] as $fault) {
        $triggered = false;
        $listener = static function (GenericEvent $event) use ($folder, $fault, &$triggered): void {
            $node = $event->getSubject();
            if ($triggered || !str_starts_with($node->getName(), prefix()) || !str_starts_with($node->getContent(), 'replaced:')) {
                return;
            }
            $triggered = true;
            if ($fault === 'exception') {
                throw new RuntimeException('Simulated failure after write');
            }
            if ($fault === 'edit') {
                $node->putContent('unrelated');
                return;
            }
            $bytes = $node->getContent();
            $name = $node->getName();
            $node->move($node->getPath() . '.moved');
            $folder->newFile($name, $bytes);
        };
        $dispatcher->addListener('\OCP\Files::postWrite', $listener);
        try {
            $result = $probe->run(true);
        } finally {
            $dispatcher->removeListener('\OCP\Files::postWrite', $listener);
        }
        check($triggered && $result['status'] === 'failed', "Missed $fault after replacement");
        $name = $result['name'];
        if ($fault === 'exception') {
            check($result['cleanup_verified'] && !$folder->nodeExists($name), 'Failed to clean up owned file');
        } elseif ($fault === 'edit') {
            check(!$result['cleanup_verified'] && !$result['content_updated'], 'Unverified bytes reported as replaced');
            check($folder->get($name)->getContent() === 'unrelated', 'Deleted an edited node');
        } else {
            check(!$result['cleanup_verified'] && str_contains($result['reason'], 'Cleanup not verified'), 'Unsafe cleanup hidden');
            check($folder->get($name)->getId() !== $result['file_id_after_create'], 'Removed replacement node');
            check($folder->get($name . '.moved')->getId() === $result['file_id_after_create'], 'Followed moved file');
        }
    }
    echo "Write exception cleaned up; edited, moved and substituted nodes preserved\n";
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
// Nextcloud's global exception handler can log a failure and still exit zero.
set_exception_handler(static function (Throwable $error): never {
    fwrite(STDERR, "$error\n");
    exit(1);
});
$root = Server::get(IRootFolder::class);
$admin = $root->getUserFolder('fixture-admin');
$file = $root->getUserFolder('fixture-file');
$empty = $root->getUserFolder('fixture-empty');

if ($argv[1] === 'seed') {
    $folder = $admin->newFolder(LEGACY);
    $folder->newFile('replace-probe.txt', 'unrelated document');
    $folder->newFolder('nested')->newFile('keep.txt', 'nested document');
    $file->newFile(LEGACY, 'ordinary file');

    file_put_contents('/tmp/before.json', json_encode(snapshot($admin, $file, $empty), JSON_THROW_ON_ERROR));
    Server::get(IUserSession::class)->setUser(Server::get(IUserManager::class)->get('fixture-admin'));

    // Also detect transient writes that leave no trace in the final snapshot.
    $events = [];
    foreach (['preCreate', 'preWrite', 'preDelete'] as $type) {
        Server::get(IEventDispatcher::class)->addListener('\OCP\Files::' . $type, static function (GenericEvent $event) use (&$events, $type): void {
            $events[] = $type . ' ' . $event->getSubject()->getPath();
        });
    }
    $controller = Server::get(DiagnosisController::class);
    $dashboard = $controller->dashboard()->getData();
    check($dashboard['test_results']['file_id_replace']['status'] === 'skipped', 'Initial check not skipped');
    $initial = requirement($dashboard);
    check($initial['status'] === 'unknown' && str_contains($initial['reason'], 'Skipped'), 'Initial dashboard promises a probe');
    checkSkipped($controller->run()->getData());
    check($events === [], 'Unexpected Files API operations: ' . implode(', ', $events));
    echo "Admin dashboard and diagnosis: skipped / unknown, no create, write or delete events\n";
    checkReplacement($controller->run(fileIdProbe: true)->getData());
    check(preg_grep('/^preWrite /', $events) && count(preg_grep('/^preDelete /', $events)) === 1, 'Unexpected writes or cleanup');
    checkCollisions();
    checkBusyProbe();
    checkCleanupFaults();
} else {
    check($argv[1] === 'verify', 'Invalid test phase');
    foreach (['default', 'file', 'empty', 'missing'] as $case) {
        checkSkipped(json_decode(file_get_contents("/tmp/$case.json"), true, flags: JSON_THROW_ON_ERROR));
        echo "OCC $case: skipped / unknown\n";
    }
    checkReplacement(json_decode(file_get_contents('/tmp/probe.json'), true, flags: JSON_THROW_ON_ERROR));
    $before = json_decode(file_get_contents('/tmp/before.json'), true, flags: JSON_THROW_ON_ERROR);
    check(snapshot($admin, $file, $empty) === $before, 'Diagnosis changed pre-existing IDs or bytes');
    echo "Existing folder, nested files and plain file unchanged; absent path still absent\n";
}
