<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Category;

/**
 * Navigates the flat list of categories of a project as a tree.
 */
final class CategoryTree {
	/** @var array<int, list<int>> */
	private array $childIdsByParentId = [];

	/**
	 * @param list<Category> $categories
	 */
	public function __construct(
		private readonly array $categories,
	) {
		foreach ($categories as $category) {
			$this->childIdsByParentId[(int)$category->getParentId()][] = $category->getId();
		}
	}

	/**
	 * @return list<int> the category and all its subcategories, at any depth
	 */
	public function subtreeIds(int $categoryId): array {
		$subtreeIds = [$categoryId];
		foreach ($this->childIdsByParentId[$categoryId] ?? [] as $childId) {
			array_push($subtreeIds, ...$this->subtreeIds($childId));
		}
		return $subtreeIds;
	}

	public function hasSiblingNamed(?int $parentId, string $name, ?int $excludedCategoryId = null): bool {
		$nameKey = mb_strtolower(trim($name));
		foreach ($this->categories as $category) {
			if ($category->getParentId() === $parentId
				&& $category->getId() !== $excludedCategoryId
				&& mb_strtolower($category->getName()) === $nameKey) {
				return true;
			}
		}
		return false;
	}

	public function contains(int $categoryId): bool {
		foreach ($this->categories as $category) {
			if ($category->getId() === $categoryId) {
				return true;
			}
		}
		return false;
	}
}
