<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Service;

use OCP\IConfig;
use OCP\IURLGenerator;

class InstanceUrl {
    public function __construct(
        private IConfig $config,
        private IURLGenerator $urlGenerator,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function read(): array {
        $overwriteCliUrl = $this->config->getSystemValueString('overwrite.cli.url', '');
        $generatedUrl = $this->absoluteUrl();
        $reachedAt = $generatedUrl !== '' ? $generatedUrl : $overwriteCliUrl;
        $httpsUrl = $this->httpsUrl($reachedAt, $overwriteCliUrl);

        return [
            'reached_at' => $reachedAt !== '' ? $reachedAt : null,
            'https_url' => $httpsUrl,
            'generated_url' => $generatedUrl !== '' ? $generatedUrl : null,
            'overwrite_cli_url' => $overwriteCliUrl !== '' ? $overwriteCliUrl : null,
            'reached_over_https' => $reachedAt !== '' && str_starts_with(strtolower($reachedAt), 'https://'),
        ];
    }

    private function absoluteUrl(): string {
        try {
            $url = $this->urlGenerator->getAbsoluteURL('/');
        } catch (\Throwable) {
            return '';
        }
        return is_string($url) ? $url : '';
    }

    private function httpsUrl(string $reachedAt, string $overwriteCliUrl): ?string {
        foreach ([$reachedAt, $overwriteCliUrl] as $candidate) {
            if ($candidate !== '' && str_starts_with(strtolower($candidate), 'https://')) {
                return $candidate;
            }
        }
        return null;
    }
}
