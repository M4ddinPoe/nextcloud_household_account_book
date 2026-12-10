<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\ReceiptApiController;
use OCA\HouseholdAccountBook\Controller\UploadedReceiptImage;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\Receipt\ReceiptRecognition;
use OCA\HouseholdAccountBook\Service\Receipt\ReceiptRecognitionService;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesUserSession;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ReceiptApiControllerTest extends TestCase {
	use CreatesTranslatingL10n;
	use CreatesUserSession;

	private IRequest&MockObject $request;
	private ReceiptRecognitionService&MockObject $service;
	private ReceiptApiController $controller;

	protected function setUp(): void {
		$this->request = $this->createMock(IRequest::class);
		$this->service = $this->createMock(ReceiptRecognitionService::class);
		$uploadedImage = new UploadedReceiptImage($this->createTranslatingL10n());
		$this->controller = new ReceiptApiController($this->request, $this->service, $uploadedImage, $this->createUserSessionFor('alice'));
	}

	public function testTellsWhetherTheServerCanReadReceipts(): void {
		$this->service->method('isAvailable')->with('alice')->willReturn(true);

		$this->assertSame(['isAvailable' => true], $this->controller->availability()->getData());
	}

	public function testStartsARecognitionOfTheUploadedImage(): void {
		$path = (string)tempnam(sys_get_temp_dir(), 'receipt');
		file_put_contents($path, 'jpeg-bytes');
		$this->request->method('getUploadedFile')->with('receipt')->willReturn(['tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => 10]);
		$this->service->method('start')->with('alice', 'jpeg-bytes')->willReturn(7);

		$response = $this->controller->start();
		unlink($path);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame(['id' => 7], $response->getData());
	}

	public function testRejectsAMissingUpload(): void {
		$this->request->method('getUploadedFile')->willReturn(null);

		$response = $this->controller->start();

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['message' => 'Please choose an image of the receipt.'], $response->getData());
	}

	public function testRejectsTooLargeImages(): void {
		$this->request->method('getUploadedFile')->willReturn(['tmp_name' => '/tmp/x', 'error' => UPLOAD_ERR_OK, 'size' => 11 * 1024 * 1024]);

		$this->assertSame(['message' => 'The image is too large.'], $this->controller->start()->getData());
	}

	public function testReturnsTheStateOfARecognition(): void {
		$this->service->method('result')->with('alice', 7)->willReturn(ReceiptRecognition::pending());

		$this->assertSame(['status' => 'pending'], $this->controller->result(7)->getData()->jsonSerialize());
	}

	public function testReportsUnknownRecognitions(): void {
		$this->service->method('result')->willThrowException(new NotFoundException('The receipt recognition does not exist.'));

		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller->result(8)->getStatus());
	}

	public function testCancelsARecognition(): void {
		$this->service->expects($this->once())->method('cancel')->with('alice', 7);

		$this->assertSame(Http::STATUS_OK, $this->controller->cancel(7)->getStatus());
	}
}
