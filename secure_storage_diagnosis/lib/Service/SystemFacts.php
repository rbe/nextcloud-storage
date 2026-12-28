<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\App\IAppManager;
use OCP\Encryption\IManager;
use OCP\IConfig;

class SystemFacts {
    /** @var list<string> */
    private const APP_IDS = [
        'encryption',
        'files_external',
        'files_antivirus',
    ];

    public function __construct(
        private IConfig $config,
        private IAppManager $appManager,
        private IManager $encryptionManager,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function collect(): array {
        return [
            'php_limits' => $this->phpLimits(),
            'background_jobs' => $this->backgroundJobs(),
            'server_side_encryption' => $this->serverSideEncryption(),
            'file_locking' => $this->fileLocking(),
            'apps' => $this->apps(),
            'custom_apps' => $this->customApps(),
            'not_measured' => [
                'administration_overview_upload_limit' => false,
                'proxy_body_limit' => false,
                'note' => 'The administration-overview upload limit and any proxy body limit were not measured.',
            ],
            'note' => 'These are bounded system facts from public Nextcloud and PHP APIs. This is not the Nextcloud support report.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function phpLimits(): array {
        return [
            'memory_limit' => $this->iniValue('memory_limit'),
            'max_execution_time' => $this->iniValue('max_execution_time'),
            'upload_max_filesize' => $this->iniValue('upload_max_filesize'),
            'post_max_size' => $this->iniValue('post_max_size'),
            'source' => 'PHP get_cfg_var',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function backgroundJobs(): array {
        $mode = 'unknown';
        $lastCron = null;
        try {
            $rawMode = $this->config->getAppValue('core', 'backgroundjobs_mode', 'ajax');
            if (is_string($rawMode) && $rawMode !== '') {
                $mode = $rawMode;
            }
            $rawLast = $this->config->getAppValue('core', 'lastcron', '');
            if (is_string($rawLast) && ctype_digit($rawLast) && (int)$rawLast > 0) {
                $lastCron = gmdate(DATE_ATOM, (int)$rawLast);
            }
        } catch (\Throwable) {
            $mode = 'unknown';
            $lastCron = null;
        }

        return [
            'mode' => $mode,
            'last_cron' => $lastCron,
            'source' => 'OCP\\IConfig core backgroundjobs_mode',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serverSideEncryption(): array {
        $enabled = null;
        try {
            $enabled = $this->encryptionManager->isEnabled() === true;
        } catch (\Throwable) {
            $enabled = null;
        }

        return [
            'enabled' => $enabled,
            'state' => $enabled === true ? 'on' : ($enabled === false ? 'off' : 'unknown'),
            'source' => 'OCP\\Encryption\\IManager::isEnabled',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fileLocking(): array {
        $enabled = null;
        $memcache = null;
        try {
            $enabled = $this->config->getSystemValueBool('filelocking.enabled', true);
            $raw = $this->config->getSystemValue('memcache.locking', null);
            if (is_string($raw) && $raw !== '') {
                $memcache = $raw;
            }
        } catch (\Throwable) {
            $enabled = null;
            $memcache = null;
        }

        return [
            'enabled' => $enabled,
            'memcache_locking' => $memcache,
            'source' => 'OCP\\IConfig filelocking.enabled and memcache.locking',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function apps(): array {
        $installedVersions = [];
        try {
            $installedVersions = $this->appManager->getAppInstalledVersions(false);
        } catch (\Throwable) {
            $installedVersions = [];
        }

        $apps = [];
        foreach (self::APP_IDS as $appId) {
            $apps[$appId] = $this->appState($appId, $installedVersions);
        }
        return $apps;
    }

    /**
     * @param array<string, mixed> $installedVersions
     * @return array<string, mixed>
     */
    private function appState(string $appId, array $installedVersions): array {
        $installed = array_key_exists($appId, $installedVersions);
        $enabled = false;
        $version = null;
        try {
            $enabled = $this->appManager->isEnabledForAnyone($appId);
            if ($installed) {
                $version = $this->appManager->getAppVersion($appId);
            }
        } catch (\Throwable) {
            $enabled = false;
        }

        $state = 'absent';
        if ($installed && $enabled) {
            $state = 'enabled';
        } elseif ($installed) {
            $state = 'disabled';
        }

        return [
            'installed' => $installed,
            'enabled' => $enabled && $installed,
            'state' => $state,
            'version' => is_string($version) && $version !== '' ? $version : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function customApps(): array {
        $writable = null;
        $source = 'unknown';
        try {
            $paths = $this->config->getSystemValue('apps_paths', null);
            if (is_array($paths)) {
                foreach ($paths as $entry) {
                    if (!is_array($entry)) {
                        continue;
                    }
                    $path = isset($entry['path']) && is_string($entry['path']) ? $entry['path'] : '';
                    $url = isset($entry['url']) && is_string($entry['url']) ? $entry['url'] : '';
                    if (!$this->isCustomAppsEntry($path, $url)) {
                        continue;
                    }
                    if ($path !== '' && is_dir($path)) {
                        $writable = is_writable($path);
                        $source = 'filesystem is_writable of the custom_apps path from apps_paths';
                    } elseif (array_key_exists('writable', $entry)) {
                        $writable = $entry['writable'] === true;
                        $source = 'OCP\\IConfig apps_paths writable flag';
                    }
                    break;
                }
            }
        } catch (\Throwable) {
            $writable = null;
            $source = 'unknown';
        }

        return [
            'writable' => $writable,
            'state' => $writable === true ? 'writable' : ($writable === false ? 'not writable' : 'unknown'),
            'source' => $source,
        ];
    }

    private function isCustomAppsEntry(string $path, string $url): bool {
        $normalizedUrl = rtrim($url, '/');
        if ($normalizedUrl === '/custom_apps' || str_ends_with($normalizedUrl, '/custom_apps')) {
            return true;
        }
        $normalizedPath = rtrim($path, '/');
        return $normalizedPath !== '' && (str_ends_with($normalizedPath, '/custom_apps') || $normalizedPath === 'custom_apps');
    }

    private function iniValue(string $key): ?string {
        $configured = get_cfg_var($key);
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }
        $value = ini_get($key);
        if ($value === false || $value === '') {
            return null;
        }
        return $value;
    }
}
