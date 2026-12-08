<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Migration;

use Closure;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Service\CategoryOrdering;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Makes categories sortable. Existing categories keep the alphabetical order they were shown in so far.
 */
class Version000600Date20261208120000 extends SimpleMigrationStep {
	private const SORT_ORDER_COLUMN = 'sort_order';

	public function __construct(
		private CategoryMapper $categoryMapper,
		private CategoryOrdering $ordering,
	) {
	}

	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		$table = $schema->getTable(CategoryMapper::TABLE_NAME);
		if ($table->hasColumn(self::SORT_ORDER_COLUMN)) {
			return null;
		}
		$table->addColumn(self::SORT_ORDER_COLUMN, Types::INTEGER, ['notnull' => true, 'default' => 0]);
		return $schema;
	}

	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		$changedCategories = $this->ordering->sortAlphabetically($this->categoryMapper->findAllOfAllProjects());
		foreach ($changedCategories as $category) {
			$this->categoryMapper->update($category);
		}
	}
}
