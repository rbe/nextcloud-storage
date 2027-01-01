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
     * App state only. Opening the settings page uses this and does not walk user folders.
     *
     * @return array<string, mixed>
     */
    public function readState(): array {
        $state = $this->appState();
        return $state + [
            'users_scanned' => 0,
            'folder_locations' => [],
            'folder_count' => 0,
            'scan_truncated_for_users' => [],
            'scan_failed_for_users' => [],
            'scan_complete' => false,
            'scan_ran' => false,
            'note' => 'Folder locations are collected when diagnosis runs, not when the settings page opens. Disabled is not the same as absent: Nextcloud 34 getInstalledApps() lists enabled apps only.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function run(): array {
        $state = $this->appState();

        $folders = [];
        $usersScanned = 0;
        $truncatedUsers = [];
        $failedUsers = [];
        $this->userManager->callForAllUsers(function (IUser $user) use (&$folders, &$usersScanned, &$truncatedUsers, &$failedUsers): void {
            $usersScanned++;
            $scan = $this->scanUserFolders($user->getUID());
            foreach ($scan['folders'] as $folder) {
                $folders[] = $folder;
            }
            if ($scan['failed']) {
                $failedUsers[] = $user->getUID();
            }
            if ($scan['truncated']) {
                $truncatedUsers[] = $user->getUID();
            }
        });

        $scanComplete = $failedUsers === [] && $truncatedUsers === [];

        return $state + [
            'users_scanned' => $usersScanned,
            'folder_locations' => $folders,
            'folder_count' => count($folders),
            'scan_truncated_for_users' => $truncatedUsers,
            'scan_failed_for_users' => $failedUsers,
            'scan_complete' => $scanComplete,
            'scan_ran' => true,
            'note' => 'Folder locations are folders whose public Files API isEncrypted() flag is set. For a folder that flag means End-to-End Encryption. Server-side encryption is a separate file flag and is not listed here. An incomplete or failed scan is unknown, not proof that no encrypted folder exists. Disabled is not the same as absent: Nextcloud 34 getInstalledApps() lists enabled apps only.',
        ];
    }

    /**
     * @return array{app_id: string, installed: bool, enabled: bool, state: string, version: mixed}
     */
    private function appState(): array {
        $installedVersions = [];
        try {
            $installedVersions = $this->appManager->getAppInstalledVersions(false);
        } catch (\Throwable) {
            $installedVersions = [];
        }
        $installed = array_key_exists(self::APP_ID, $installedVersions);
        $enabledForAnyone = $this->appManager->isEnabledForAnyone(self::APP_ID);
        $version = null;
        if ($installed) {
            try {
                $version = $this->appManager->getAppVersion(self::APP_ID);
            } catch (\Throwable) {
                $version = $installedVersions[self::APP_ID] ?? null;
            }
        }

        $state = 'absent';
        if ($installed && $enabledForAnyone) {
            $state = 'enabled';
        } elseif ($installed) {
            $state = 'disabled';
        }

        return [
            'app_id' => self::APP_ID,
            'installed' => $installed,
            'enabled' => $enabledForAnyone,
            'state' => $state,
            'version' => $version,
        ];
    }

    /**
     * @return array{folders: list<array<string, mixed>>, truncated: bool, failed: bool}
     */
    private function scanUserFolders(string $userId): array {
        $folders = [];
        $truncated = false;
        $failed = false;
        $seen = 0;

        try {
            $userFolder = $this->rootFolder->getUserFolder($userId);
        } catch (NotFoundException|\Throwable) {
            return ['folders' => [], 'truncated' => false, 'failed' => true];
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
                $failed = true;
                continue;
            }
            foreach ($listing as $node) {
                $seen++;
                if ($seen > self::MAX_NODES_PER_USER) {
                    $truncated = true;
                    break 2;
                }
                if ($node instanceof Folder) {
                    try {
                        if ($node->isEncrypted()) {
                            $folders[] = [
                                'user_id' => $userId,
                                'path' => $node->getPath(),
                                'file_id' => $node->getId(),
                                'name' => $node->getName(),
                            ];
                        }
                    } catch (\Throwable) {
                        $failed = true;
                    }
                    $stack[] = [$node, $depth + 1];
                }
            }
        }

        return ['folders' => $folders, 'truncated' => $truncated, 'failed' => $failed];
    }
}
