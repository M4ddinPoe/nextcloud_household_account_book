<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class MemberApiController extends Controller {
	use RespondsWithJson;

	public function __construct(
		IRequest $request,
		private ProjectSettingsService $projectSettingsService,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Expects the same member format as when creating a project:
	 * {type: 'user', userId: string} or {type: 'custom', displayName: string}.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/projects/{projectId}/members')]
	public function create(int $projectId, string $type = '', ?string $userId = null, ?string $displayName = null): JSONResponse {
		return $this->respond(function () use ($projectId, $type, $userId, $displayName) {
			$memberInput = MemberInput::fromRequestData(['type' => $type, 'userId' => $userId, 'displayName' => $displayName]);
			return $this->projectSettingsService->addMember($projectId, $this->currentUserId(), $memberInput);
		}, Http::STATUS_CREATED);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: '/api/projects/{projectId}/members/{memberId}')]
	public function destroy(int $projectId, int $memberId): JSONResponse {
		return $this->respond(fn () => $this->projectSettingsService->removeMember($projectId, $this->currentUserId(), $memberId));
	}
}
