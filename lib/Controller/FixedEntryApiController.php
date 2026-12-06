<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use Closure;
use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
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
	private const ENTRIES_URL = '/api/projects/{projectId}/fixed-entries';
	private const ENTRY_URL = '/api/projects/{projectId}/fixed-entries/{entryId}';

	public function __construct(
		IRequest $request,
		private FixedEntryService $fixedEntryService,
		private FixedEntryInputParser $inputParser,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: self::ENTRIES_URL)]
	public function index(int $projectId): JSONResponse {
		return $this->respond(fn () => $this->fixedEntryService->findAll($projectId, $this->currentUserId()));
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: self::ENTRIES_URL)]
	public function create(int $projectId, string $title = '', int $amountCents = 0, string $type = '', ?int $memberId = null): JSONResponse {
		return $this->respond(function () use ($projectId, $title, $amountCents, $type, $memberId) {
			$input = $this->inputParser->parse($title, $amountCents, $type, $memberId);
			return $this->fixedEntryService->create($projectId, $this->currentUserId(), $input);
		}, Http::STATUS_CREATED);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: self::ENTRY_URL)]
	public function update(int $projectId, int $entryId, string $title = '', int $amountCents = 0, string $type = '', ?int $memberId = null): JSONResponse {
		return $this->respond(function () use ($projectId, $entryId, $title, $amountCents, $type, $memberId) {
			$input = $this->inputParser->parse($title, $amountCents, $type, $memberId);
			return $this->fixedEntryService->update($projectId, $entryId, $this->currentUserId(), $input);
		});
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: self::ENTRY_URL)]
	public function destroy(int $projectId, int $entryId): JSONResponse {
		return $this->respond(fn () => $this->fixedEntryService->delete($projectId, $entryId, $this->currentUserId()));
	}

	/**
	 * @param Http::STATUS_* $successStatus
	 */
	private function respond(Closure $action, int $successStatus = Http::STATUS_OK): JSONResponse {
		try {
			return new JSONResponse($action(), $successStatus);
		} catch (NotFoundException $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_NOT_FOUND);
		} catch (AccessDeniedException $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_FORBIDDEN);
		} catch (InvalidFixedEntryException $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}

	private function currentUserId(): string {
		return $this->userSession->getUser()?->getUID() ?? '';
	}
}
