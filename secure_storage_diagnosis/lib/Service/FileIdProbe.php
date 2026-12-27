<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\Files\File;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\IUserManager;

class FileIdProbe {
    private const FOLDER_NAME = 'SecureStorageDiagnosisProbe';
    private const FILE_NAME = 'replace-probe.txt';

    public function __construct(
        private IRootFolder $rootFolder,
        private IUserManager $userManager,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function run(?string $userId): array {
        $resolvedUserId = $this->resolveUserId($userId);
        if ($resolvedUserId === null) {
            return [
                'ran' => false,
                'error' => 'No user is available for the file-id replace probe.',
            ];
        }

        try {
            $userFolder = $this->rootFolder->getUserFolder($resolvedUserId);
        } catch (NotFoundException|\Throwable $e) {
            return [
                'ran' => false,
                'user_id' => $resolvedUserId,
                'error' => $e->getMessage(),
            ];
        }

        $folder = null;
        $file = null;
        try {
            if ($userFolder->nodeExists(self::FOLDER_NAME)) {
                $existing = $userFolder->get(self::FOLDER_NAME);
                $existing->delete();
            }
            $folder = $userFolder->newFolder(self::FOLDER_NAME);
            $file = $folder->newFile(self::FILE_NAME, 'secure-storage-diagnosis-original');
            if (!$file instanceof File) {
                throw new \RuntimeException('Probe path is not a file.');
            }

            $idAfterCreate = $file->getId();
            $file->putContent('secure-storage-diagnosis-replaced');
            $reloaded = $folder->get(self::FILE_NAME);
            if (!$reloaded instanceof File) {
                throw new \RuntimeException('Replaced path is not a file.');
            }
            $idAfterReplace = $reloaded->getId();
            $contentAfterReplace = $reloaded->getContent();

            $kept = $idAfterCreate !== null && $idAfterCreate === $idAfterReplace;

            return [
                'ran' => true,
                'user_id' => $resolvedUserId,
                'path' => $reloaded->getPath(),
                'file_id_after_create' => $idAfterCreate,
                'file_id_after_replace' => $idAfterReplace,
                'replace_kept_file_id' => $kept,
                'content_updated' => $contentAfterReplace === 'secure-storage-diagnosis-replaced',
                'note' => 'This replace uses the public Files API putContent on the probed user home. It records whether that replace kept the Nextcloud file id on this instance.',
            ];
        } catch (\Throwable $e) {
            return [
                'ran' => false,
                'user_id' => $resolvedUserId,
                'error' => $e->getMessage(),
            ];
        } finally {
            try {
                if ($folder !== null) {
                    $folder->delete();
                } elseif ($userFolder->nodeExists(self::FOLDER_NAME)) {
                    $userFolder->get(self::FOLDER_NAME)->delete();
                }
            } catch (\Throwable) {
            }
        }
    }

    private function resolveUserId(?string $userId): ?string {
        if ($userId !== null && $userId !== '') {
            return $this->userManager->userExists($userId) ? $userId : null;
        }

        $found = null;
        $this->userManager->callForAllUsers(function ($user) use (&$found): void {
            if ($found === null) {
                $found = $user->getUID();
            }
        });
        return $found;
    }
}
