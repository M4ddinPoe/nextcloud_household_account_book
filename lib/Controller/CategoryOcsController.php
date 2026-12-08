<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCA\HouseholdAccountBook\Service\CategoryService;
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
 * @psalm-import-type HouseholdAccountBookCategory from ResponseDefinitions
 */
class CategoryOcsController extends OCSController {
	use RunsOcsActions;

	public function __construct(
		IRequest $request,
		private CategoryService $categoryService,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * List the categories of a household account book
	 *
	 * @param int $projectId ID of the household account book
	 * @return DataResponse<Http::STATUS_OK, list<HouseholdAccountBookCategory>, array{}>
	 * @throws OCSNotFoundException Household account book not found or current user is no member
	 *
	 * 200: Categories returned in their order; subcategories reference their parent via parentId
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/api/v1/projects/{projectId}/categories')]
	public function index(int $projectId): DataResponse {
		$categories = $this->run(fn () => $this->categoryService->findAll($projectId, $this->currentUserId()));
		return new DataResponse(array_map(static fn (Category $category): array => $category->jsonSerialize(), $categories));
	}

	/**
	 * Create a category or subcategory (admin only)
	 *
	 * @param int $projectId ID of the household account book
	 * @param string $name Name, unique among its siblings
	 * @param ?int $parentId ID of the parent category, or null for a top-level category
	 * @return DataResponse<Http::STATUS_CREATED, HouseholdAccountBookCategory, array{}>
	 * @throws OCSBadRequestException Name or parent is invalid
	 * @throws OCSForbiddenException Current user is not the admin
	 * @throws OCSNotFoundException Household account book not found or current user is no member
	 *
	 * 201: Category created
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/api/v1/projects/{projectId}/categories')]
	public function create(int $projectId, string $name = '', ?int $parentId = null): DataResponse {
		$category = $this->run(fn () => $this->categoryService->create($projectId, $this->currentUserId(), $parentId, $name));
		return new DataResponse($category->jsonSerialize(), Http::STATUS_CREATED);
	}

	/**
	 * Rename a category (admin only)
	 *
	 * @param int $projectId ID of the household account book
	 * @param int $categoryId ID of the category
	 * @param string $name New name, unique among its siblings
	 * @return DataResponse<Http::STATUS_OK, HouseholdAccountBookCategory, array{}>
	 * @throws OCSBadRequestException Name is invalid
	 * @throws OCSForbiddenException Current user is not the admin
	 * @throws OCSNotFoundException Household account book or category not found
	 *
	 * 200: Category renamed
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PUT', url: '/api/v1/projects/{projectId}/categories/{categoryId}')]
	public function update(int $projectId, int $categoryId, string $name = ''): DataResponse {
		$category = $this->run(fn () => $this->categoryService->rename($projectId, $this->currentUserId(), $categoryId, $name));
		return new DataResponse($category->jsonSerialize());
	}

	/**
	 * Move a category one position up or down among its siblings (admin only)
	 *
	 * At the first or last position the order stays as it is.
	 *
	 * @param int $projectId ID of the household account book
	 * @param int $categoryId ID of the category
	 * @param string $direction "up" or "down"
	 * @return DataResponse<Http::STATUS_OK, list<HouseholdAccountBookCategory>, array{}>
	 * @throws OCSBadRequestException Direction is invalid
	 * @throws OCSForbiddenException Current user is not the admin
	 * @throws OCSNotFoundException Household account book or category not found
	 *
	 * 200: All categories of the household account book in their new order
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/api/v1/projects/{projectId}/categories/{categoryId}/move')]
	public function move(int $projectId, int $categoryId, string $direction = ''): DataResponse {
		$categories = $this->run(fn () => $this->categoryService->move($projectId, $this->currentUserId(), $categoryId, $direction));
		return new DataResponse(array_map(static fn (Category $category): array => $category->jsonSerialize(), $categories));
	}

	/**
	 * Delete a category together with its subcategories (admin only)
	 *
	 * Entries that used a deleted category keep existing without a category.
	 *
	 * @param int $projectId ID of the household account book
	 * @param int $categoryId ID of the category
	 * @return DataResponse<Http::STATUS_OK, array{deletedIds: list<int>}, array{}>
	 * @throws OCSForbiddenException Current user is not the admin
	 * @throws OCSNotFoundException Household account book or category not found
	 *
	 * 200: Category deleted; deletedIds contains it and all its subcategories
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/api/v1/projects/{projectId}/categories/{categoryId}')]
	public function destroy(int $projectId, int $categoryId): DataResponse {
		$deletedIds = $this->run(fn () => $this->categoryService->delete($projectId, $this->currentUserId(), $categoryId));
		return new DataResponse(['deletedIds' => $deletedIds]);
	}
}
