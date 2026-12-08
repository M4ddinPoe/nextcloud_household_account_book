<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Service\CategoryService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class CategoryApiController extends Controller {
	use RespondsWithJson;

	public function __construct(
		IRequest $request,
		private CategoryService $categoryService,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/api/projects/{projectId}/categories')]
	public function index(int $projectId): JSONResponse {
		return $this->respond(fn () => $this->categoryService->findAll($projectId, $this->currentUserId()));
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/projects/{projectId}/categories')]
	public function create(int $projectId, string $name = '', ?int $parentId = null): JSONResponse {
		return $this->respond(
			fn () => $this->categoryService->create($projectId, $this->currentUserId(), $parentId, $name),
			Http::STATUS_CREATED,
		);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/api/projects/{projectId}/categories/{categoryId}')]
	public function update(int $projectId, int $categoryId, string $name = ''): JSONResponse {
		return $this->respond(fn () => $this->categoryService->rename($projectId, $this->currentUserId(), $categoryId, $name));
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/api/projects/{projectId}/categories/{categoryId}/move')]
	public function move(int $projectId, int $categoryId, string $direction = ''): JSONResponse {
		return $this->respond(fn () => $this->categoryService->move($projectId, $this->currentUserId(), $categoryId, $direction));
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: '/api/projects/{projectId}/categories/{categoryId}')]
	public function destroy(int $projectId, int $categoryId): JSONResponse {
		return $this->respond(fn () => ['deletedIds' => $this->categoryService->delete($projectId, $this->currentUserId(), $categoryId)]);
	}
}
