<?php

declare(strict_types=1);

namespace OCP\App {
    interface IAppManager {
        public function getAppInstalledVersions(bool $onlyEnabled = false): array;

        public function isEnabledForAnyone(string $appId): bool;

        public function getAppVersion(string $appId, bool $useCache = true): string;

        public function getInstalledApps();
    }
}

namespace OCP\Files {
    interface IRootFolder {
        public function getUserFolder(string $userId);
    }

    class NotFoundException extends \Exception {
    }

    interface Node {
        public function getName(): string;

        public function getPath(): string;

        public function getId(): ?int;

        public function isEncrypted(): bool;
    }

    interface Folder extends Node {
        public function getDirectoryListing(): array;
    }
}

namespace OCP {
    interface IUser {
        public function getUID(): string;
    }

    interface IUserManager {
        public function callForAllUsers(callable $callback): void;
    }

    interface IConfig {
        public function getSystemValueBool(string $key, bool $default = false): bool;
    }
}

namespace OCP\Http\Client {
    interface IClientService {
        public function newClient();
    }

    interface IClient {
        public function get(string $url, array $options = []);
    }

    interface IResponse {
        public function getStatusCode(): int;

        public function getBody(): string;
    }
}
