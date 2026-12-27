<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCA\SecureStorageDiagnosis\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\Files\AppData\IAppDataFactory;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Lock\ILockingProvider;
use OCP\Security\ISecureRandom;

final class FileIdProbe {
    private const LOCK = Application::APP_ID . '/file-id-probe';
    public const SKIPPED = [
        'ran' => false,
        'status' => 'skipped',
        'reason' => 'Skipped. The optional file-ID test in private app data was not selected.',
        'replace_kept_file_id' => null,
        'content_updated' => null,
        'cleanup_verified' => null,
    ];

    public function __construct(
        private IAppManager $apps,
        private IAppDataFactory $appData,
        private IRootFolder $root,
        private ILockingProvider $locks,
        private ISecureRandom $random,
    ) {
    }

    /**
     * Files API writes and deletes act on paths, not IDs. Keep the only writer
     * under one lock in this app's namespace, outside users' writable trees.
     *
     * @return array<string, mixed>
     */
    public function run(bool $enabled = false): array {
        if (!$enabled) {
            return self::SKIPPED;
        }

        try {
            $this->locks->acquireLock(self::LOCK, ILockingProvider::LOCK_EXCLUSIVE);
        } catch (\Throwable) {
            return $this->failure('Could not lock the file-ID probe. Another run may be active.');
        }

        try {
            if (!$this->locks->isLocked(self::LOCK, ILockingProvider::LOCK_EXCLUSIVE)) {
                $result = $this->failure('File locking is unavailable. No probe file was created.');
            } else {
                $result = $this->probe();
            }
        } catch (\Throwable) {
            $result = $this->failure('Could not prepare or check the private app-data path.');
        } finally {
            try {
                $this->locks->releaseLock(self::LOCK, ILockingProvider::LOCK_EXCLUSIVE);
            } catch (\Throwable) {
                $result['status'] = 'failed';
                $result['reason'] .= ' Could not release the probe lock.';
            }
        }
        return $result;
    }

    private function probe(): array {
        $version = $this->apps->getAppVersion(Application::APP_ID);
        if (!preg_match('/^[0-9][0-9A-Za-z.+-]*$/D', $version)) {
            return $this->failure('Cannot determine a safe plugin version for the probe name.');
        }
        $suffix = $this->random->generate(32, '0123456789abcdef');
        $name = Application::APP_ID . "-{$version}-file-id-{$suffix}.txt";

        // Let Nextcloud initialize the app directory. SimpleFS lacks public
        // file IDs, so use the public Files API for the actual measurement.
        $this->appData->get(Application::APP_ID)->getFolder('/');
        $folder = $this->root->get($this->root->getAppDataDirectoryName() . '/' . Application::APP_ID);
        if (!$folder instanceof Folder) {
            return $this->failure('The private app-data directory is unavailable.');
        }
        if (!$this->missing($folder, $name)) {
            return $this->failure("App-data path $name already exists. Nothing was overwritten or deleted.");
        }

        $marker = bin2hex(random_bytes(16));
        $original = "original:$marker";
        $replacement = "replaced:$marker";
        try {
            $file = $folder->newFile($name, $original);
            $id = $file->getId();
        } catch (\Throwable) {
            return $this->failure("Could not confirm creation of $name. No cleanup attempted; inspect app data.");
        }
        if (!is_int($id) || $id <= 0) {
            return $this->failure("Missing file ID for $name. No cleanup attempted; inspect app data.");
        }

        return $this->replaceAndCleanUp($folder, $name, $id, $original, $replacement);
    }

    private function replaceAndCleanUp(Folder $folder, string $name, int $id, string $original, string $replacement): array {
        $result = $this->failure("Could not verify the replacement bytes or file ID for $name.");
        $result['name'] = $name;
        $result['file_id_after_create'] = $id;
        try {
            $file = $this->ownedFile($folder, $name, $id, [$original]);
            $result['ran'] = true;
            $file->putContent($replacement);
            $after = $folder->get($name);
            if ($after instanceof File && $after->getPath() === $folder->getFullPath($name)) {
                $afterId = $after->getId();
                $result['file_id_after_replace'] = $afterId;
                $result['content_updated'] = $after->getSize() === strlen($replacement) && $after->getContent() === $replacement;
                if ($result['content_updated'] && is_int($afterId) && $afterId > 0) {
                    $result['replace_kept_file_id'] = $afterId === $id;
                    $result['status'] = 'completed';
                    $result['reason'] = "Private app data: replacement bytes verified, file ID $id → $afterId.";
                }
            }
        } catch (\Throwable) {
            $result['reason'] = "File-ID test failed while checking or replacing $name.";
        } finally {
            // Even a throwing putContent may have written the new bytes.
            // Never follow a moved node or delete anything with a different ID.
            $result['cleanup_verified'] = $this->removeOwnedFile($folder, $name, $id, [$original, $replacement]);
            if (!$result['cleanup_verified']) {
                $result['status'] = 'failed';
                $result['reason'] .= " Cleanup not verified for $name; inspect app data. No further deletion attempted.";
            } else {
                $result['reason'] .= ' Temporary file removed.';
            }
        }
        return $result;
    }

    private function removeOwnedFile(Folder $folder, string $name, int $id, array $expected): bool {
        try {
            $this->ownedFile($folder, $name, $id, $expected)->delete();
            return $this->missing($folder, $name);
        } catch (\Throwable) {
            return false;
        }
    }

    private function missing(Folder $folder, string $name): bool {
        // nodeExists() also returns false on permission errors.
        try {
            $folder->get($name);
            return false;
        } catch (NotFoundException) {
            return true;
        }
    }

    private function ownedFile(Folder $folder, string $name, int $id, array $expected): File {
        $node = $folder->get($name);
        if (!$node instanceof File || $node->getId() !== $id || $node->getPath() !== $folder->getFullPath($name)
            || !in_array($node->getSize(), array_map('strlen', $expected), true)
            || !in_array($node->getContent(), $expected, true)) {
            throw new \RuntimeException('Probe file identity or content changed.');
        }
        return $node;
    }

    private function failure(string $reason): array {
        return [
            'status' => 'failed',
            'reason' => $reason,
            'target' => 'appdata',
        ] + self::SKIPPED;
    }
}
