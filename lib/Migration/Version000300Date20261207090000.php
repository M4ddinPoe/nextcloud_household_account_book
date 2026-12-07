<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Migration;

use Closure;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCA\HouseholdAccountBook\Service\DefaultCategories;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Creates the category table and gives all existing household account books the default categories.
 */
class Version000300Date20261207090000 extends SimpleMigrationStep {
	public function __construct(
		private ProjectMapper $projectMapper,
		private DefaultCategories $defaultCategories,
	) {
	}

	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		if ($schema->hasTable(CategoryMapper::TABLE_NAME)) {
			return null;
		}
		$table = $schema->createTable(CategoryMapper::TABLE_NAME);
		$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$table->addColumn('project_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('parent_id', Types::BIGINT, ['notnull' => false, 'unsigned' => true]);
		$table->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 255]);
		$table->setPrimaryKey(['id']);
		$table->addIndex(['project_id'], 'hab_categories_project');
		return $schema;
	}

	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		foreach ($this->projectMapper->findAllIds() as $projectId) {
			$this->defaultCategories->createFor($projectId);
		}
	}
}
