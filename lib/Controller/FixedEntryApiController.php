<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Service\FixedEntryInputParser;
use OCA\HouseholdAccountBook\Service\FixedEntryService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class FixedEntryApiController extends Controller {
	use RespondsWithJson;

	public function __construct(
		IRequest $request,
		private FixedEntryService $fixedEntryService,
		private FixedEntryInputParser $inputParser,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/api/projects/{projectId}/fixed-entries')]
	public function index(int $projectId): JSONResponse {
		return $this->respond(fn () => $this->fixedEntryService->findAll($projectId, $this->currentUserId()));
	}

	/**
	 * @param array<array-key, mixed> $shares list of {memberId, basisPoints}
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/projects/{projectId}/fixed-entries')]
	public function create(int $projectId, string $title = '', int $amountCents = 0, string $type = '', ?int $payerMemberId = null, ?int $categoryId = null, ?string $splitMode = null, array $shares = []): JSONResponse {
		return $this->respond(function () use ($projectId, $title, $amountCents, $type, $payerMemberId, $categoryId, $splitMode, $shares) {
			$input = $this->inputParser->parse($title, $amountCents, $type, $payerMemberId, $categoryId, $splitMode, $shares);
			return $this->fixedEntryService->create($projectId, $this->currentUserId(), $input);
		}, Http::STATUS_CREATED);
	}

	/**
	 * @param array<array-key, mixed> $shares list of {memberId, basisPoints}
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/api/projects/{projectId}/fixed-entries/{entryId}')]
	public function update(int $projectId, int $entryId, string $title = '', int $amountCents = 0, string $type = '', ?int $payerMemberId = null, ?int $categoryId = null, ?string $splitMode = null, array $shares = []): JSONResponse {
		return $this->respond(function () use ($projectId, $entryId, $title, $amountCents, $type, $payerMemberId, $categoryId, $splitMode, $shares) {
			$input = $this->inputParser->parse($title, $amountCents, $type, $payerMemberId, $categoryId, $splitMode, $shares);
			return $this->fixedEntryService->update($projectId, $entryId, $this->currentUserId(), $input);
		});
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: '/api/projects/{projectId}/fixed-entries/{entryId}')]
	public function destroy(int $projectId, int $entryId): JSONResponse {
		return $this->respond(fn () => $this->fixedEntryService->delete($projectId, $entryId, $this->currentUserId()));
	}
}
