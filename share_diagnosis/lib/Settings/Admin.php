<?php

declare(strict_types=1);

namespace OCA\ShareDiagnosis\Settings;

use OCA\ShareDiagnosis\AppInfo\Application;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;
use OCP\Util;

class Admin implements ISettings {
    public function getForm(): TemplateResponse {
        Util::addScript(Application::APP_ID, 'admin');
        Util::addStyle(Application::APP_ID, 'admin');
        return new TemplateResponse(Application::APP_ID, 'admin', [], '');
    }

    public function getSection(): string {
        return 'share_diagnosis';
    }

    public function getPriority(): int {
        return 50;
    }
}
