<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\TransferApiController;
use OCA\HouseholdAccountBook\Controller\UploadedImportFile;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Service\Transfer\ExportService;
use OCA\HouseholdAccountBook\Service\Transfer\ImportService;
use OCA\HouseholdAccountBook\Service\Transfer\ImportSummary;
use OCA\HouseholdAccountBook\Service\Transfer\ProjectExport;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TransferApiControllerTest extends TestCase {
	use CreatesTranslatingL10n;

	private IRequest&MockObject $request;
	private ExportService&MockObject $exportService;
	private ImportService&MockObject $importService;
	private TransferApiController $controller;

	protected function setUp(): void {
		$this->request = $this->createMock(IRequest::class);
		$this->exportService = $this->createMock(ExportService::class);
		$this->importService = $this->createMock(ImportService::class);
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);
		$uploadedFile = new UploadedImportFile($this->createTranslatingL10n());
		$this->controller = new TransferApiController($this->request, $this->exportService, $this->importService, $uploadedFile, $userSession);
	}

	public function testExportReturnsFileNameAndContent(): void {
		$this->exportService->method('export')->with(5, 'alice')->willReturn(new ProjectExport('Family', '2026-12-08', ['format' => 'household_account_book']));

		$response = $this->controller->export(5);

		$this->assertSame('Family 2026-12-08.json', $response->getData()->jsonSerialize()['fileName']);
	}

	public function testExportToFilesReturnsThePathOfTheSavedFile(): void {
		$this->exportService->method('saveToFiles')->with(5, 'alice', '/Backups')->willReturn('/Backups/Family 2026-12-08.json');

		$this->assertSame(['path' => '/Backups/Family 2026-12-08.json'], $this->controller->exportToFiles(5, '/Backups')->getData());
	}

	public function testImportsTheUploadedFile(): void {
		$uploadPath = tempnam(sys_get_temp_dir(), 'import');
		file_put_contents($uploadPath, 'csv');
		$this->request->method('getUploadedFile')->with('file')->willReturn(['tmp_name' => $uploadPath, 'error' => UPLOAD_ERR_OK, 'size' => 3]);
		$this->importService->expects($this->once())->method('import')->with(5, 'alice', 'cospend', 'csv')->willReturn(new ImportSummary());

		$response = $this->controller->import(5, 'cospend');
		unlink($uploadPath);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
	}

	public function testImportsAFileFromTheNextcloudFilesWhenAPathIsGiven(): void {
		$this->importService->expects($this->once())->method('importFromFiles')->with(5, 'alice', 'cospend', '/family.csv')->willReturn(new ImportSummary());

		$this->controller->import(5, 'cospend', '/family.csv');
	}

	public function testImportWithoutFileIsABadRequest(): void {
		$this->request->method('getUploadedFile')->willReturn(null);

		$response = $this->controller->import(5, 'cospend');

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['message' => 'Please choose a file.'], $response->getData());
	}

	public function testMembersCannotImport(): void {
		$this->importService->method('importFromFiles')->willThrowException(new AccessDeniedException('Only the admin can change the setup.'));

		$this->assertSame(Http::STATUS_FORBIDDEN, $this->controller->import(5, 'cospend', '/family.csv')->getStatus());
	}
}
