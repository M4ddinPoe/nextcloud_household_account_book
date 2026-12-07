<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Migration;

use Closure;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Lets fixed entries refer to an optional category.
 */
class Version000400Date20261207160000 extends SimpleMigrationStep {
	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		$table = $schema->getTable(FixedEntryMapper::TABLE_NAME);
		if ($table->hasColumn('category_id')) {
			return null;
		}
		$table->addColumn('category_id', Types::BIGINT, ['notnull' => false, 'unsigned' => true]);
		return $schema;
	}
}
