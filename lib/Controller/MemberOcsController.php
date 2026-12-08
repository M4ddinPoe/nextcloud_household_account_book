<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\AppFramework\OCS\OCSNotFoundException;
use OCP\AppFramework\OCSController;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * @psalm-import-type HouseholdAccountBookMember from ResponseDefinitions
 */
class MemberOcsController extends OCSController {
	use RunsOcsActions;

	public function __construct(
		IRequest $request,
		private ProjectSettingsService $projectSettingsService,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Add a member to a household account book (admin only)
	 *
	 * @param int $projectId ID of the household account book
	 * @param string $type "user" for a Nextcloud user or "custom" for a member known only by name
	 * @param ?string $userId Nextcloud user ID, required for type "user"
	 * @param ?string $displayName Name of the member, required for type "custom"
	 * @return DataResponse<Http::STATUS_CREATED, HouseholdAccountBookMember, array{}>
	 * @throws OCSBadRequestException Member data is invalid or the member already exists
	 * @throws OCSForbiddenException Current user is not the admin
	 * @throws OCSNotFoundException Household account book not found or current user is no member
	 *
	 * 201: Member added
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/api/v1/projects/{projectId}/members')]
	public function create(int $projectId, string $type = '', ?string $userId = null, ?string $displayName = null): DataResponse {
		$member = $this->run(function () use ($projectId, $type, $userId, $displayName) {
			$memberInput = MemberInput::fromRequestData(['type' => $type, 'userId' => $userId, 'displayName' => $displayName]);
			return $this->projectSettingsService->addMember($projectId, $this->currentUserId(), $memberInput);
		});
		return new DataResponse($member->jsonSerialize(), Http::STATUS_CREATED);
	}

	/**
	 * Remove a member from a household account book (admin only)
	 *
	 * Fixed entries of the member become shared entries. Members involved in expenses cannot be removed.
	 *
	 * @param int $projectId ID of the household account book
	 * @param int $memberId ID of the member to remove
	 * @return DataResponse<Http::STATUS_OK, HouseholdAccountBookMember, array{}>
	 * @throws OCSBadRequestException Member is the admin or involved in expenses
	 * @throws OCSForbiddenException Current user is not the admin
	 * @throws OCSNotFoundException Household account book or member not found
	 *
	 * 200: Member removed
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/api/v1/projects/{projectId}/members/{memberId}')]
	public function destroy(int $projectId, int $memberId): DataResponse {
		$member = $this->run(fn () => $this->projectSettingsService->removeMember($projectId, $this->currentUserId(), $memberId));
		return new DataResponse($member->jsonSerialize());
	}
}
