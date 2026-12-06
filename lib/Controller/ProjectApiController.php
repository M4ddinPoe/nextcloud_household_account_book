<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class ProjectApiController extends Controller {
	public function __construct(
		IRequest $request,
		private ProjectService $projectService,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/api/projects')]
	public function index(): JSONResponse {
		return new JSONResponse($this->projectService->findAllForUser($this->currentUserId()));
	}

	/**
	 * @param list<mixed> $members
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/projects')]
	public function create(string $title = '', array $members = []): JSONResponse {
		try {
			$memberInputs = array_map(MemberInput::fromRequestData(...), $members);
			$project = $this->projectService->create($title, $this->currentUserId(), $memberInputs);
			return new JSONResponse($project, Http::STATUS_CREATED);
		} catch (InvalidProjectException $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}

	private function currentUserId(): string {
		return $this->userSession->getUser()?->getUID() ?? '';
	}
}
