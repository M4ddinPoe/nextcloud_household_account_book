<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectService;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class ProjectApiController extends Controller {
	use RespondsWithJson;

	public function __construct(
		IRequest $request,
		private ProjectService $projectService,
		private ProjectSettingsService $projectSettingsService,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/api/projects')]
	public function index(): JSONResponse {
		return $this->respond(fn () => $this->projectService->findAllForUser($this->currentUserId()));
	}

	/**
	 * @param list<mixed> $members
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/projects')]
	public function create(string $title = '', array $members = []): JSONResponse {
		return $this->respond(function () use ($title, $members) {
			$memberInputs = array_map(MemberInput::fromRequestData(...), $members);
			return $this->projectService->create($title, $this->currentUserId(), $memberInputs);
		}, Http::STATUS_CREATED);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/api/projects/{projectId}')]
	public function update(int $projectId, string $title = ''): JSONResponse {
		return $this->respond(fn () => $this->projectSettingsService->rename($projectId, $this->currentUserId(), $title));
	}
}
