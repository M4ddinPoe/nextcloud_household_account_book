<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Migration;

use Closure;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000100Date20261206120000 extends SimpleMigrationStep {
	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		$this->createProjectsTable($schema);
		$this->createMembersTable($schema);
		return $schema;
	}

	private function createProjectsTable(ISchemaWrapper $schema): void {
		if ($schema->hasTable(ProjectMapper::TABLE_NAME)) {
			return;
		}
		$table = $schema->createTable(ProjectMapper::TABLE_NAME);
		$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$table->addColumn('title', Types::STRING, ['notnull' => true, 'length' => 255]);
		$table->addColumn('created_by', Types::STRING, ['notnull' => true, 'length' => 64]);
		$table->addColumn('created_at', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->setPrimaryKey(['id']);
	}

	private function createMembersTable(ISchemaWrapper $schema): void {
		if ($schema->hasTable(MemberMapper::TABLE_NAME)) {
			return;
		}
		$table = $schema->createTable(MemberMapper::TABLE_NAME);
		$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$table->addColumn('project_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('user_id', Types::STRING, ['notnull' => false, 'length' => 64]);
		$table->addColumn('display_name', Types::STRING, ['notnull' => true, 'length' => 255]);
		$table->addColumn('role', Types::STRING, ['notnull' => true, 'length' => 16]);
		$table->setPrimaryKey(['id']);
		$table->addIndex(['project_id'], 'hab_members_project');
		$table->addUniqueIndex(['project_id', 'user_id'], 'hab_members_project_user');
		$table->addIndex(['user_id'], 'hab_members_user');
	}
}
