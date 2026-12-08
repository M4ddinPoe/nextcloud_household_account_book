<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\ExpenseMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Exception\InvalidCategoryException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\IDBConnection;
use OCP\IL10N;

/**
 * Every member may read the categories, only the admin may change them.
 */
class CategoryService {
	public function __construct(
		private CategoryMapper $categoryMapper,
		private FixedEntryMapper $fixedEntryMapper,
		private ExpenseMapper $expenseMapper,
		private CategoryValidator $validator,
		private CategoryOrdering $ordering,
		private ProjectAccess $projectAccess,
		private IL10N $l10n,
		private IDBConnection $db,
	) {
	}

	/**
	 * @return list<Category>
	 */
	public function findAll(int $projectId, string $userId): array {
		$this->projectAccess->requireMembership($projectId, $userId);
		return $this->categoryMapper->findAllForProject($projectId);
	}

	public function create(int $projectId, string $userId, ?int $parentId, string $name): Category {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$categories = $this->categoryMapper->findAllForProject($projectId);
		$validName = $this->validator->validate(new CategoryTree($categories), $parentId, $name);
		$position = $this->ordering->nextPosition($categories, $parentId);
		return $this->categoryMapper->insert(Category::create($projectId, $parentId, $validName, $position));
	}

	/**
	 * Moves the category one position up or down among its siblings.
	 *
	 * @return list<Category> all categories of the project in their new order
	 */
	public function move(int $projectId, string $userId, int $categoryId, string $direction): array {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$moveDirection = CategoryMoveDirection::tryFrom($direction)
			?? throw new InvalidCategoryException($this->l10n->t('Unknown direction: %s', [$direction]));
		$this->findCategory($projectId, $categoryId);
		$changedCategories = $this->ordering->move($this->categoryMapper->findAllForProject($projectId), $categoryId, $moveDirection);
		$this->db->beginTransaction();
		try {
			array_walk($changedCategories, fn (Category $category) => $this->categoryMapper->update($category));
			$this->db->commit();
		} catch (\Throwable $exception) {
			$this->db->rollBack();
			throw $exception;
		}
		return $this->categoryMapper->findAllForProject($projectId);
	}

	public function rename(int $projectId, string $userId, int $categoryId, string $name): Category {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$category = $this->findCategory($projectId, $categoryId);
		$categoryTree = new CategoryTree($this->categoryMapper->findAllForProject($projectId));
		$category->setName($this->validator->validate($categoryTree, $category->getParentId(), $name, $categoryId));
		return $this->categoryMapper->update($category);
	}

	/**
	 * Deletes the category together with all its subcategories. Entries keep existing without category.
	 *
	 * @return list<int> ids of all deleted categories
	 */
	public function delete(int $projectId, string $userId, int $categoryId): array {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$this->findCategory($projectId, $categoryId);
		$categoryTree = new CategoryTree($this->categoryMapper->findAllForProject($projectId));
		$deletedIds = $categoryTree->subtreeIds($categoryId);
		$this->db->beginTransaction();
		try {
			$this->fixedEntryMapper->unassignCategories($projectId, $deletedIds);
			$this->expenseMapper->unassignCategories($projectId, $deletedIds);
			$this->categoryMapper->deleteByIds($projectId, $deletedIds);
			$this->db->commit();
			return $deletedIds;
		} catch (\Throwable $exception) {
			$this->db->rollBack();
			throw $exception;
		}
	}

	private function findCategory(int $projectId, int $categoryId): Category {
		$category = $this->categoryMapper->findInProject($categoryId, $projectId);
		if ($category === null) {
			throw new NotFoundException($this->l10n->t('The category does not exist.'));
		}
		return $category;
	}
}
