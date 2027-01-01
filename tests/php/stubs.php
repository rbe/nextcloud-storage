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
        public function getSystemValue(string $key, mixed $default = null): mixed;

        public function getSystemValueString(string $key, string $default = ''): string;

        public function getSystemValueBool(string $key, bool $default = false): bool;

        public function getAppValue(string $app, string $key, string $default = ''): string;

        public function setAppValue(string $app, string $key, string $value): void;

        public function deleteAppValue(string $app, string $key): void;
    }
}

namespace OCP\Encryption {
    interface IManager {
        public function isEnabled(): bool;
    }
}

namespace OCP\AppFramework {
    class App {
        public function __construct(string $appName) {
        }
    }
}

namespace OCP\AppFramework\Bootstrap {
    interface IRegistrationContext {
    }

    interface IBootContext {
    }

    interface IBootstrap {
        public function register(IRegistrationContext $context): void;

        public function boot(IBootContext $context): void;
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
