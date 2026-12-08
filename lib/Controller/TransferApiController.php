<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Service\Transfer\ExportService;
use OCA\HouseholdAccountBook\Service\Transfer\ImportService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Export and import of a household account book on the setup page.
 */
class TransferApiController extends Controller {
	use RespondsWithJson;

	public function __construct(
		IRequest $request,
		private ExportService $exportService,
		private ImportService $importService,
		private UploadedImportFile $uploadedImportFile,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * The export file name and content; the browser saves it as a download.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/api/projects/{projectId}/export')]
	public function export(int $projectId): JSONResponse {
		return $this->respond(fn () => $this->exportService->export($projectId, $this->currentUserId()));
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/projects/{projectId}/export/files')]
	public function exportToFiles(int $projectId, string $folderPath = ''): JSONResponse {
		return $this->respond(fn () => ['path' => $this->exportService->saveToFiles($projectId, $this->currentUserId(), $folderPath)]);
	}

	/**
	 * Imports either an uploaded file or, if a path is given, a file from the user's Nextcloud files.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/projects/{projectId}/import')]
	public function import(int $projectId, string $format = '', string $path = ''): JSONResponse {
		return $this->respond(fn () => $path === ''
			? $this->importService->import($projectId, $this->currentUserId(), $format, $this->uploadedImportFile->read($this->request))
			: $this->importService->importFromFiles($projectId, $this->currentUserId(), $format, $path));
	}
}
