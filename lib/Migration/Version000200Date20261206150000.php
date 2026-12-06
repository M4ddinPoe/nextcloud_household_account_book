<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Migration;

use Closure;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000200Date20261206150000 extends SimpleMigrationStep {
	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		if ($schema->hasTable(FixedEntryMapper::TABLE_NAME)) {
			return null;
		}
		$table = $schema->createTable(FixedEntryMapper::TABLE_NAME);
		$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$table->addColumn('project_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('member_id', Types::BIGINT, ['notnull' => false, 'unsigned' => true]);
		$table->addColumn('type', Types::STRING, ['notnull' => true, 'length' => 32]);
		$table->addColumn('title', Types::STRING, ['notnull' => true, 'length' => 255]);
		$table->addColumn('amount_cents', Types::BIGINT, ['notnull' => true]);
		$table->setPrimaryKey(['id']);
		$table->addIndex(['project_id'], 'hab_fixed_entries_project');
		return $schema;
	}
}
