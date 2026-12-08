<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use Collator;
use OCA\HouseholdAccountBook\Db\Category;

/**
 * Positions of categories among their siblings. Every method renumbers a level without gaps
 * and returns only the categories whose sort order changed, so callers save just those.
 */
class CategoryOrdering {
	/**
	 * @param list<Category> $categories all categories of a project
	 */
	public function nextPosition(array $categories, ?int $parentId): int {
		$positions = array_map(static fn (Category $sibling): int => $sibling->getSortOrder(), $this->siblingsOf($categories, $parentId));
		return $positions === [] ? 0 : max($positions) + 1;
	}

	/**
	 * Moves the category one position up or down among its siblings; at the edge nothing changes.
	 *
	 * @param list<Category> $categories all categories of a project
	 * @return list<Category> changed categories
	 */
	public function move(array $categories, int $categoryId, CategoryMoveDirection $direction): array {
		$category = $this->findById($categories, $categoryId);
		$siblings = $this->siblingsOf($categories, $category->getParentId());
		$index = array_search($category, $siblings, true);
		$targetIndex = (int)$index + $direction->offset();
		if (!isset($siblings[$targetIndex])) {
			return [];
		}
		[$siblings[$index], $siblings[$targetIndex]] = [$siblings[$targetIndex], $category];
		return $this->renumber($siblings);
	}

	/**
	 * Orders every level alphabetically by name, as the categories were shown before they became sortable.
	 *
	 * @param list<Category> $categories categories of any number of projects
	 * @return list<Category> changed categories
	 */
	public function sortAlphabetically(array $categories): array {
		$levels = [];
		foreach ($categories as $category) {
			$levels[$category->getProjectId() . ':' . (int)$category->getParentId()][] = $category;
		}
		$changed = [];
		foreach ($levels as $siblings) {
			usort($siblings, $this->nameComparison());
			array_push($changed, ...$this->renumber($siblings));
		}
		return $changed;
	}

	/**
	 * @param list<Category> $categories
	 * @return list<Category> siblings in their current order
	 */
	private function siblingsOf(array $categories, ?int $parentId): array {
		$siblings = array_values(array_filter($categories, static fn (Category $category): bool => $category->getParentId() === $parentId));
		usort($siblings, static fn (Category $first, Category $second): int => [$first->getSortOrder(), $first->getId()] <=> [$second->getSortOrder(), $second->getId()]);
		return $siblings;
	}

	/**
	 * @param list<Category> $categories
	 */
	private function findById(array $categories, int $categoryId): Category {
		foreach ($categories as $category) {
			if ($category->getId() === $categoryId) {
				return $category;
			}
		}
		throw new \InvalidArgumentException('Unknown category ' . $categoryId);
	}

	/**
	 * @param array<int, Category> $siblings in their new order
	 * @return list<Category> changed categories
	 */
	private function renumber(array $siblings): array {
		$changed = [];
		foreach (array_values($siblings) as $position => $sibling) {
			if ($sibling->getSortOrder() !== $position) {
				$sibling->setSortOrder($position);
				$changed[] = $sibling;
			}
		}
		return $changed;
	}

	/**
	 * @return callable(Category, Category): int
	 */
	private function nameComparison(): callable {
		if (!class_exists(Collator::class)) {
			return static fn (Category $first, Category $second): int => strcasecmp($first->getName(), $second->getName());
		}
		$collator = new Collator('root');
		return static fn (Category $first, Category $second): int => (int)$collator->compare($first->getName(), $second->getName());
	}
}
