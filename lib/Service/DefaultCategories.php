<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;

/**
 * Creates the categories every household account book starts with. The names
 * are user data the admin may rename, therefore they are not translated.
 */
class DefaultCategories {
	/** @var array<string, array<string, mixed>> */
	private const CATEGORY_TREE = [
		'Leben' => [
			'Wohnung' => [],
			'Versicherungen' => [],
		],
		'Transport' => [
			'Auto' => [
				'Tanken' => [],
				'Werkstatt' => [],
				'Versicherung' => [],
			],
			'Bus & Bahn' => [],
		],
		'Allgemein' => [],
		'Lernen / Weiterbildung' => [],
		'Party' => [
			'Geschenke' => [],
		],
		'Restaurant' => [
			'Lieferdienst' => [],
		],
		'Sport' => [
			'Ausrüstung' => [],
			'Abos / Eintritte' => [],
		],
		'Unterhaltung' => [
			'Streaming' => [],
			'Musik' => [],
			'Zeitungen/Magazine' => [],
		],
		'Sonstiges' => [],
	];

	public function __construct(
		private CategoryMapper $categoryMapper,
	) {
	}

	public function createFor(int $projectId): void {
		$this->createLevel($projectId, null, self::CATEGORY_TREE);
	}

	/**
	 * @param array<string, array<string, mixed>> $categoryTree
	 */
	private function createLevel(int $projectId, ?int $parentId, array $categoryTree): void {
		foreach ($categoryTree as $name => $subcategoryTree) {
			$category = $this->categoryMapper->insert(Category::create($projectId, $parentId, $name));
			/** @var array<string, array<string, mixed>> $subcategoryTree */
			$this->createLevel($projectId, $category->getId(), $subcategoryTree);
		}
	}
}
