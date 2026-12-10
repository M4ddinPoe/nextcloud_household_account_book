<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\OcrLanguageController;
use OCP\App\IAppManager;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\StreamResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

class OcrLanguageControllerTest extends TestCase {
	private string $appPath;
	private OcrLanguageController $controller;

	protected function setUp(): void {
		$this->appPath = sys_get_temp_dir() . '/hab-ocr-' . uniqid();
		mkdir($this->appPath . '/js/ocr', 0777, true);
		file_put_contents($this->appPath . '/js/ocr/deu.traineddata.gz', 'gzip');
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('getAppPath')->with('household_account_book')->willReturn($this->appPath);
		$this->controller = new OcrLanguageController($this->createMock(IRequest::class), $appManager);
	}

	protected function tearDown(): void {
		unlink($this->appPath . '/js/ocr/deu.traineddata.gz');
		rmdir($this->appPath . '/js/ocr');
		rmdir($this->appPath . '/js');
		rmdir($this->appPath);
	}

	public function testServesTheLanguageDataAsFile(): void {
		$response = $this->controller->languageData('deu');

		$this->assertInstanceOf(StreamResponse::class, $response);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
	}

	public function testDoesNotServeOtherLanguagesOrMissingFiles(): void {
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller->languageData('fra')->getStatus());
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller->languageData('eng')->getStatus());
	}
}
