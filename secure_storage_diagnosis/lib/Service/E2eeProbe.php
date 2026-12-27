<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\App\IAppManager;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\IUser;
use OCP\IUserManager;

class E2eeProbe {
    private const APP_ID = 'end_to_end_encryption';
    private const MAX_NODES_PER_USER = 5000;
    private const MAX_DEPTH = 32;

    public function __construct(
        private IAppManager $appManager,
        private IRootFolder $rootFolder,
        private IUserManager $userManager,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function run(): array {
        $installedApps = $this->appManager->getInstalledApps();
        $installed = in_array(self::APP_ID, $installedApps, true);
        $enabledForAnyone = $this->appManager->isEnabledForAnyone(self::APP_ID);
        $version = null;
        if ($installed) {
            try {
                $version = $this->appManager->getAppVersion(self::APP_ID);
            } catch (\Throwable) {
                $version = null;
            }
        }

        $folders = [];
        $usersScanned = 0;
        $truncatedUsers = [];
        $this->userManager->callForAllUsers(function (IUser $user) use (&$folders, &$usersScanned, &$truncatedUsers): void {
            $usersScanned++;
            $scan = $this->scanUserFolders($user->getUID());
            foreach ($scan['folders'] as $folder) {
                $folders[] = $folder;
            }
            if ($scan['truncated']) {
                $truncatedUsers[] = $user->getUID();
            }
        });

        return [
            'app_id' => self::APP_ID,
            'installed' => $installed,
            'enabled' => $enabledForAnyone,
            'version' => $version,
            'users_scanned' => $usersScanned,
            'folder_locations' => $folders,
            'folder_count' => count($folders),
            'scan_truncated_for_users' => $truncatedUsers,
            'note' => 'Folder locations are folders whose public Files API isEncrypted() flag is set. For a folder that flag means End-to-End Encryption. Server-side encryption is a separate file flag and is not listed here.',
        ];
    }

    /**
     * @return array{folders: list<array<string, mixed>>, truncated: bool}
     */
    private function scanUserFolders(string $userId): array {
        $folders = [];
        $truncated = false;
        $seen = 0;

        try {
            $userFolder = $this->rootFolder->getUserFolder($userId);
        } catch (NotFoundException|\Throwable) {
            return ['folders' => [], 'truncated' => false];
        }

        $stack = [[$userFolder, 0]];
        while ($stack !== []) {
            [$folder, $depth] = array_pop($stack);
            if (!$folder instanceof Folder) {
                continue;
            }
            if ($depth > self::MAX_DEPTH) {
                $truncated = true;
                continue;
            }
            try {
                $listing = $folder->getDirectoryListing();
            } catch (\Throwable) {
                continue;
            }
            foreach ($listing as $node) {
                $seen++;
                if ($seen > self::MAX_NODES_PER_USER) {
                    $truncated = true;
                    break 2;
                }
                if ($node instanceof Folder) {
                    if ($node->isEncrypted()) {
                        $folders[] = [
                            'user_id' => $userId,
                            'path' => $node->getPath(),
                            'file_id' => $node->getId(),
                            'name' => $node->getName(),
                        ];
                    }
                    $stack[] = [$node, $depth + 1];
                }
            }
        }

        return ['folders' => $folders, 'truncated' => $truncated];
    }
}
