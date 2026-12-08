<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectDetails;
use OCA\HouseholdAccountBook\Service\ProjectService;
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
 * @psalm-import-type HouseholdAccountBookProject from ResponseDefinitions
 */
class ProjectOcsController extends OCSController {
	use RunsOcsActions;

	public function __construct(
		IRequest $request,
		private ProjectService $projectService,
		private ProjectSettingsService $projectSettingsService,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * List the household account books the current user is a member of
	 *
	 * @return DataResponse<Http::STATUS_OK, list<HouseholdAccountBookProject>, array{}>
	 *
	 * 200: Household account books with their members returned
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/api/v1/projects')]
	public function index(): DataResponse {
		$projects = $this->projectService->findAllForUser($this->currentUserId());
		return new DataResponse(array_map(static fn (ProjectDetails $project): array => $project->jsonSerialize(), $projects));
	}

	/**
	 * Create a household account book with the current user as admin
	 *
	 * @param string $title Title of the household account book
	 * @param list<array{type: string, userId?: string, displayName?: string}> $members Further members: a Nextcloud user (type "user" with userId) or a custom member (type "custom" with displayName)
	 * @return DataResponse<Http::STATUS_CREATED, HouseholdAccountBookProject, array{}>
	 * @throws OCSBadRequestException Title or members are invalid
	 *
	 * 201: Household account book created
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/api/v1/projects')]
	public function create(string $title = '', array $members = []): DataResponse {
		$project = $this->run(function () use ($title, $members) {
			$memberInputs = array_map(MemberInput::fromRequestData(...), $members);
			return $this->projectService->create($title, $this->currentUserId(), $memberInputs);
		});
		return new DataResponse($project->jsonSerialize(), Http::STATUS_CREATED);
	}

	/**
	 * Rename a household account book (admin only)
	 *
	 * @param int $projectId ID of the household account book
	 * @param string $title New title
	 * @return DataResponse<Http::STATUS_OK, HouseholdAccountBookProject, array{}>
	 * @throws OCSBadRequestException Title is invalid
	 * @throws OCSForbiddenException Current user is not the admin
	 * @throws OCSNotFoundException Household account book not found or current user is no member
	 *
	 * 200: Household account book renamed
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PUT', url: '/api/v1/projects/{projectId}')]
	public function update(int $projectId, string $title = ''): DataResponse {
		$project = $this->run(fn () => $this->projectSettingsService->rename($projectId, $this->currentUserId(), $title));
		return new DataResponse($project->jsonSerialize());
	}
}
