<?php

declare(strict_types=1);

namespace OCA\SecureStorageDiagnosis\Controller;

use OCA\SecureStorageDiagnosis\AppInfo\Application;
use OCA\SecureStorageDiagnosis\Service\DiagnosisRunner;
use OCA\SecureStorageDiagnosis\Service\ReportExport;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class DiagnosisController extends Controller {
    public function __construct(
        IRequest $request,
        private DiagnosisRunner $diagnosisRunner,
        private ReportExport $reportExport,
        private IUserSession $userSession,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    public function dashboard(): JSONResponse {
        $user = $this->userSession->getUser();
        $userId = $user?->getUID();
        return new JSONResponse($this->diagnosisRunner->snapshot($userId));
    }

    public function run(?string $scannerUrl = null, ?string $scannerToken = null, bool $fileIdProbe = false): JSONResponse {
        $user = $this->userSession->getUser();
        $userId = $user?->getUID();
        $report = $this->diagnosisRunner->run($scannerUrl, $userId, $scannerToken, $fileIdProbe);
        return new JSONResponse($this->reportExport->withoutSecrets($report));
    }

    #[NoCSRFRequired]
    public function export(): DataDownloadResponse {
        $user = $this->userSession->getUser();
        $userId = $user?->getUID();
        $json = $this->reportExport->encode($this->diagnosisRunner->exportReport($userId));
        return new DataDownloadResponse($json, ReportExport::FILENAME, 'application/json');
    }
}
