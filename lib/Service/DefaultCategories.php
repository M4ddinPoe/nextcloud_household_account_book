<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\Project;
use OCP\IL10N;
use OCP\IUserManager;
use OCP\L10N\IFactory;

/**
 * Creates the categories every household account book starts with. The names are stored
 * in the language of the book's creator; afterwards they are user data the admin may rename.
 */
class DefaultCategories {
	/** @var array<string, array<string, mixed>> */
	private const CATEGORY_TREE = [
		'Life' => [
			'Housing' => [],
			'Insurances' => [],
		],
		'Transport' => [
			'Car' => [
				'Fuel' => [],
				'Repairs' => [],
				'Insurance' => [],
			],
			'Bus & train' => [],
		],
		'General' => [],
		'Learning / Further education' => [],
		'Party' => [
			'Gifts' => [],
		],
		'Restaurant' => [
			'Food delivery' => [],
		],
		'Sport' => [
			'Equipment' => [],
			'Memberships / Admission' => [],
		],
		'Entertainment' => [
			'Streaming' => [],
			'Music' => [],
			'Newspapers/Magazines' => [],
		],
		'Miscellaneous' => [],
	];

	public function __construct(
		private CategoryMapper $categoryMapper,
		private IFactory $l10nFactory,
		private IUserManager $userManager,
	) {
	}

	public function createFor(Project $project): void {
		$translations = $this->translationsOf($project->getCreatedBy());
		$this->createLevel($project->getId(), null, self::CATEGORY_TREE, $translations);
	}

	private function translationsOf(string $userId): IL10N {
		$language = $this->l10nFactory->getUserLanguage($this->userManager->get($userId));
		return $this->l10nFactory->get(Application::APP_ID, $language);
	}

	/**
	 * @param array<string, array<string, mixed>> $categoryTree
	 */
	private function createLevel(int $projectId, ?int $parentId, array $categoryTree, IL10N $translations): void {
		$position = 0;
		foreach ($categoryTree as $name => $subcategoryTree) {
			$category = Category::create($projectId, $parentId, $translations->t($name), $position++);
			$savedCategory = $this->categoryMapper->insert($category);
			/** @var array<string, array<string, mixed>> $subcategoryTree */
			$this->createLevel($projectId, $savedCategory->getId(), $subcategoryTree, $translations);
		}
	}
}
