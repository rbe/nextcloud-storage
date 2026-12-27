<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Sections;

use OCA\SecureStorageDiagnosis\AppInfo\Application;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Settings\IIconSection;

class AdminSection implements IIconSection {
    public function __construct(
        private IL10N $l,
        private IURLGenerator $urlGenerator,
    ) {
    }

    public function getIcon(): string {
        return $this->urlGenerator->imagePath(Application::APP_ID, 'app.svg');
    }

    public function getID(): string {
        return 'secure_storage_diagnosis';
    }

    public function getName(): string {
        return $this->l->t('Secure Storage Diagnosis');
    }

    public function getPriority(): int {
        return 80;
    }
}
