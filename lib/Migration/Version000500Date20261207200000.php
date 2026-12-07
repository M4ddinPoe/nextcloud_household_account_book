<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Migration;

use Closure;
use OCA\HouseholdAccountBook\Db\ExpenseMapper;
use OCA\HouseholdAccountBook\Db\ExpenseShareMapper;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Creates the tables for variable expenses and the members they are shared by.
 */
class Version000500Date20261207200000 extends SimpleMigrationStep {
	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		if ($schema->hasTable(ExpenseMapper::TABLE_NAME)) {
			return null;
		}
		$this->createExpenseTable($schema);
		$this->createShareTable($schema);
		return $schema;
	}

	private function createExpenseTable(ISchemaWrapper $schema): void {
		$table = $schema->createTable(ExpenseMapper::TABLE_NAME);
		$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$table->addColumn('project_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('payer_member_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('title', Types::STRING, ['notnull' => true, 'length' => 255]);
		$table->addColumn('amount_cents', Types::BIGINT, ['notnull' => true]);
		$table->addColumn('category_id', Types::BIGINT, ['notnull' => false, 'unsigned' => true]);
		$table->addColumn('expense_date', Types::DATE, ['notnull' => true]);
		$table->addColumn('split_mode', Types::STRING, ['notnull' => true, 'length' => 16]);
		$table->setPrimaryKey(['id']);
		$table->addIndex(['project_id', 'expense_date'], 'hab_expenses_project_date');
	}

	private function createShareTable(ISchemaWrapper $schema): void {
		$table = $schema->createTable(ExpenseShareMapper::TABLE_NAME);
		$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$table->addColumn('project_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('expense_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('member_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('basis_points', Types::INTEGER, ['notnull' => false]);
		$table->setPrimaryKey(['id']);
		$table->addIndex(['project_id'], 'hab_expense_shares_project');
		$table->addIndex(['expense_id'], 'hab_expense_shares_expense');
	}
}
