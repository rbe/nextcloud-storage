<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\App\IAppManager;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\IConfig;
use OCP\IUserManager;

class StorageProbe {
    public function __construct(
        private IConfig $config,
        private IRootFolder $rootFolder,
        private IUserManager $userManager,
        private IAppManager $appManager,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function run(?string $userId): array {
        $objectStore = $this->config->getSystemValue('objectstore', null);
        $objectStoreMulti = $this->config->getSystemValue('objectstore_multibucket', null);
        $filesExternalEnabled = $this->appManager->isEnabledForAnyone('files_external');

        $homes = [];
        if ($userId !== null && $userId !== '') {
            $homes[] = $this->describeUserHome($userId);
        } else {
            $this->userManager->callForAllUsers(function ($user) use (&$homes): void {
                $homes[] = $this->describeUserHome($user->getUID());
            });
        }

        $inferred = $this->inferPrimaryType($objectStore, $objectStoreMulti, $homes);

        return [
            'objectstore_configured' => is_array($objectStore),
            'objectstore_class' => is_array($objectStore) && isset($objectStore['class']) && is_string($objectStore['class'])
                ? $objectStore['class']
                : null,
            'objectstore_multibucket_configured' => is_array($objectStoreMulti),
            'files_external_enabled' => $filesExternalEnabled,
            'user_homes' => $homes,
            'inferred_primary_storage' => $inferred,
            'note' => 'Public APIs can show object-store system config, home storage ids, mount type, and mount provider. They do not name the host disk or the provider product.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function describeUserHome(string $userId): array {
        try {
            $folder = $this->rootFolder->getUserFolder($userId);
        } catch (NotFoundException|\Throwable $e) {
            return [
                'user_id' => $userId,
                'available' => false,
                'error' => $e->getMessage(),
            ];
        }

        $storage = $folder->getStorage();
        $mount = $folder->getMountPoint();
        $storageId = $storage->getId();

        return [
            'user_id' => $userId,
            'available' => true,
            'storage_id' => $storageId,
            'mount_point' => $mount->getMountPoint(),
            'mount_type' => $mount->getMountType(),
            'mount_provider' => $mount->getMountProvider(),
            'mount_storage_id' => $mount->getStorageId(),
        ];
    }

    /**
     * @param mixed $objectStore
     * @param mixed $objectStoreMulti
     * @param list<array<string, mixed>> $homes
     */
    private function inferPrimaryType(mixed $objectStore, mixed $objectStoreMulti, array $homes): string {
        if (is_array($objectStore) || is_array($objectStoreMulti)) {
            return 'objectstore';
        }
        foreach ($homes as $home) {
            $storageId = isset($home['storage_id']) && is_string($home['storage_id']) ? $home['storage_id'] : '';
            if (str_starts_with($storageId, 'object::')) {
                return 'objectstore';
            }
        }
        foreach ($homes as $home) {
            $storageId = isset($home['storage_id']) && is_string($home['storage_id']) ? $home['storage_id'] : '';
            if (str_starts_with($storageId, 'home::') || str_starts_with($storageId, 'local::')) {
                return 'local_or_home';
            }
        }
        return 'unknown';
    }
}
