<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Service\Receipt\ReceiptRecognitionService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class ReceiptApiController extends Controller {
	use RespondsWithJson;

	public function __construct(
		IRequest $request,
		private ReceiptRecognitionService $recognitionService,
		private UploadedReceiptImage $uploadedReceiptImage,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Whether receipts can be read on the server; otherwise the browser reads them itself.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/api/receipts/availability')]
	public function availability(): JSONResponse {
		return $this->respond(fn () => ['isAvailable' => $this->recognitionService->isAvailable($this->currentUserId())]);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/receipts/recognitions')]
	public function start(): JSONResponse {
		return $this->respond(
			fn () => ['id' => $this->recognitionService->start($this->currentUserId(), $this->uploadedReceiptImage->read($this->request))],
			Http::STATUS_CREATED,
		);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/api/receipts/recognitions/{recognitionId}')]
	public function result(int $recognitionId): JSONResponse {
		return $this->respond(fn () => $this->recognitionService->result($this->currentUserId(), $recognitionId));
	}

	/**
	 * Gives up a recognition and deletes its image, e.g. when the AI takes too long.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: '/api/receipts/recognitions/{recognitionId}')]
	public function cancel(int $recognitionId): JSONResponse {
		return $this->respond(function () use ($recognitionId): array {
			$this->recognitionService->cancel($this->currentUserId(), $recognitionId);
			return [];
		});
	}
}
