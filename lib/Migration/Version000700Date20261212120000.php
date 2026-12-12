<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Migration;

use Closure;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryShare;
use OCA\HouseholdAccountBook\Db\FixedEntryShareMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Lets fixed expenses be shared by members like variable expenses. Existing expenses of one member
 * are borne by that member, expenses of the whole household are split equally among its current members.
 */
class Version000700Date20261212120000 extends SimpleMigrationStep {
	private const SPLIT_MODE_COLUMN = 'split_mode';

	/** @var array<int, list<int>> */
	private array $memberIdsByProject = [];

	public function __construct(
		private FixedEntryMapper $fixedEntryMapper,
		private FixedEntryShareMapper $shareMapper,
		private MemberMapper $memberMapper,
	) {
	}

	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		$entryTable = $schema->getTable(FixedEntryMapper::TABLE_NAME);
		if ($entryTable->hasColumn(self::SPLIT_MODE_COLUMN)) {
			return null;
		}
		$entryTable->addColumn(self::SPLIT_MODE_COLUMN, Types::STRING, ['notnull' => false, 'length' => 16]);
		$shareTable = $schema->createTable(FixedEntryShareMapper::TABLE_NAME);
		$shareTable->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$shareTable->addColumn('project_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$shareTable->addColumn('fixed_entry_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$shareTable->addColumn('member_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$shareTable->addColumn('basis_points', Types::INTEGER, ['notnull' => false]);
		$shareTable->setPrimaryKey(['id']);
		$shareTable->addIndex(['project_id'], 'hab_fixed_shares_project');
		$shareTable->addIndex(['fixed_entry_id'], 'hab_fixed_shares_entry');
		return $schema;
	}

	/**
	 * @param Closure(): ISchemaWrapper $schemaClosure
	 */
	#[\Override]
	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		foreach ($this->fixedEntryMapper->findAllOfAllProjects() as $entry) {
			if ($entry->getSplitMode() === null && FixedEntryType::tryFrom($entry->getType())?->isExpense() === true) {
				$this->shareEqually($entry);
			}
		}
	}

	private function shareEqually(FixedEntry $entry): void {
		$memberId = $entry->getMemberId();
		$memberIds = $memberId === null ? $this->memberIdsOf($entry->getProjectId()) : [$memberId];
		foreach ($memberIds as $shareMemberId) {
			$this->shareMapper->insert(FixedEntryShare::create($entry->getProjectId(), $entry->getId(), $shareMemberId, null));
		}
		$entry->setSplitMode(ExpenseSplitMode::Equal->value);
		$this->fixedEntryMapper->update($entry);
	}

	/**
	 * @return list<int>
	 */
	private function memberIdsOf(int $projectId): array {
		return $this->memberIdsByProject[$projectId] ??= array_map(
			static fn (Member $member): int => $member->getId(),
			$this->memberMapper->findAllForProject($projectId),
		);
	}
}
