<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Migration;

use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryShare;
use OCA\HouseholdAccountBook\Db\FixedEntryShareMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Migration\Version000700Date20261212120000;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;

class Version000700Date20261212120000Test extends TestCase {
	public function testSharesExistingExpensesByTheirMemberOrAllMembersAndLeavesIncomeAlone(): void {
		$householdRent = $this->entry(10, FixedEntryType::MonthlyExpense, null);
		$gymOfBob = $this->entry(11, FixedEntryType::MonthlyExpense, 2);
		$salary = $this->entry(12, FixedEntryType::Income, 1);
		$alreadyShared = $this->entry(13, FixedEntryType::YearlyExpense, 1, 'percentage');
		$fixedEntryMapper = $this->createMock(FixedEntryMapper::class);
		$fixedEntryMapper->method('findAllOfAllProjects')->willReturn([$householdRent, $gymOfBob, $salary, $alreadyShared]);
		$updated = [];
		$fixedEntryMapper->method('update')->willReturnCallback(function (FixedEntry $entry) use (&$updated) {
			$updated[] = [$entry->getId(), $entry->getSplitMode()];
			return $entry;
		});
		$shareMapper = $this->createMock(FixedEntryShareMapper::class);
		$inserted = [];
		$shareMapper->method('insert')->willReturnCallback(function (FixedEntryShare $share) use (&$inserted) {
			$inserted[] = [$share->getFixedEntryId(), $share->getMemberId(), $share->getBasisPoints()];
			return $share;
		});
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findAllForProject')->willReturn([TestMembers::admin(), TestMembers::member()]);

		$migration = new Version000700Date20261212120000($fixedEntryMapper, $shareMapper, $memberMapper);
		$migration->postSchemaChange($this->createMock(IOutput::class), fn () => $this->createMock(ISchemaWrapper::class), []);

		$this->assertSame([[10, 1, null], [10, 2, null], [11, 2, null]], $inserted);
		$this->assertSame([[10, 'equal'], [11, 'equal']], $updated);
	}

	private function entry(int $id, FixedEntryType $type, ?int $memberId, ?string $splitMode = null): FixedEntry {
		$entry = new FixedEntry();
		$entry->setId($id);
		$entry->setProjectId(TestMembers::PROJECT_ID);
		$entry->setType($type->value);
		$entry->setMemberId($memberId);
		$entry->setSplitMode($splitMode);
		return $entry;
	}
}
