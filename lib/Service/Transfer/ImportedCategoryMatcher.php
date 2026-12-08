<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\CategoryService;
use OCP\IL10N;

/**
 * Finds the categories of the household account book for imported categories by name on the same level;
 * missing categories are created at the end of their level.
 */
class ImportedCategoryMatcher {
	/** @var list<Category> */
	private array $categories = [];
	/** @var array<string, ImportedCategory> */
	private array $importedByKey = [];
	/** @var array<string, int> */
	private array $categoryIds = [];

	public function __construct(
		private CategoryMapper $categoryMapper,
		private CategoryService $categoryService,
		private IL10N $l10n,
	) {
	}

	/**
	 * @param list<ImportedCategory> $importedCategories
	 * @return array<string, int> category id by imported key
	 */
	public function match(int $projectId, string $userId, array $importedCategories, ImportSummary $summary): array {
		$this->categories = $this->categoryMapper->findAllForProject($projectId);
		$this->importedByKey = [];
		$this->categoryIds = [];
		foreach ($importedCategories as $importedCategory) {
			$this->importedByKey[$importedCategory->key] = $importedCategory;
		}
		foreach ($importedCategories as $importedCategory) {
			$this->resolve($projectId, $userId, $importedCategory, $summary, 0);
		}
		return $this->categoryIds;
	}

	private function resolve(int $projectId, string $userId, ImportedCategory $importedCategory, ImportSummary $summary, int $depth): int {
		if (isset($this->categoryIds[$importedCategory->key])) {
			return $this->categoryIds[$importedCategory->key];
		}
		if ($depth > count($this->importedByKey)) {
			throw new InvalidTransferException($this->l10n->t('The categories of the file contain a loop.'));
		}
		$parentId = $importedCategory->parentKey === null
			? null
			: $this->resolve($projectId, $userId, $this->importedParentOf($importedCategory), $summary, $depth + 1);
		$category = $this->findSibling($parentId, $importedCategory->name);
		if ($category === null) {
			$category = $this->categoryService->create($projectId, $userId, $parentId, $importedCategory->name);
			$this->categories[] = $category;
			$summary->addCreatedCategory($category->getName());
		}
		return $this->categoryIds[$importedCategory->key] = $category->getId();
	}

	private function importedParentOf(ImportedCategory $importedCategory): ImportedCategory {
		return $this->importedByKey[(string)$importedCategory->parentKey]
			?? throw new InvalidTransferException($this->l10n->t('The file refers to a category that it does not contain.'));
	}

	private function findSibling(?int $parentId, string $name): ?Category {
		$nameKey = mb_strtolower(trim($name));
		foreach ($this->categories as $category) {
			if ($category->getParentId() === $parentId && mb_strtolower($category->getName()) === $nameKey) {
				return $category;
			}
		}
		return null;
	}
}
