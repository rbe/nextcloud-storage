<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Settings;

use OCA\SecureStorageDiagnosis\AppInfo\Application;
use OCA\SecureStorageDiagnosis\Service\DiagnosisRunner;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IUserSession;
use OCP\Settings\ISettings;
use OCP\Util;

class Admin implements ISettings {
    public function __construct(
        private DiagnosisRunner $diagnosisRunner,
        private IUserSession $userSession,
    ) {
    }

    public function getForm(): TemplateResponse {
        Util::addScript(Application::APP_ID, 'admin');
        Util::addStyle(Application::APP_ID, 'admin');
        $user = $this->userSession->getUser();
        $dashboard = $this->diagnosisRunner->snapshot($user?->getUID());
        return new TemplateResponse(Application::APP_ID, 'admin', [
            'dashboard' => $dashboard,
        ], '');
    }

    public function getSection(): string {
        return 'secure_storage_diagnosis';
    }

    public function getPriority(): int {
        return 50;
    }
}
