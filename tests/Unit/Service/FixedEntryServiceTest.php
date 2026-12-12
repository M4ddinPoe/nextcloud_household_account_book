<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryShare;
use OCA\HouseholdAccountBook\Db\FixedEntryShareMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\ExpenseShareValidator;
use OCA\HouseholdAccountBook\Service\FixedEntryInput;
use OCA\HouseholdAccountBook\Service\FixedEntryService;
use OCA\HouseholdAccountBook\Service\FixedEntryValidator;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use OCP\IDBConnection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FixedEntryServiceTest extends TestCase {
	use CreatesTranslatingL10n;

	private const PROJECT_ID = TestMembers::PROJECT_ID;

	private FixedEntryMapper&MockObject $fixedEntryMapper;
	private FixedEntryShareMapper&MockObject $shareMapper;
	private IDBConnection&MockObject $db;
	private FixedEntryService $fixedEntryService;

	protected function setUp(): void {
		$this->fixedEntryMapper = $this->createMock(FixedEntryMapper::class);
		$this->fixedEntryMapper->method('insert')->willReturnCallback(function (FixedEntry $entry) {
			$entry->setId(10);
			return $entry;
		});
		$this->fixedEntryMapper->method('update')->willReturnArgument(0);
		$this->fixedEntryMapper->method('delete')->willReturnArgument(0);
		$this->shareMapper = $this->createMock(FixedEntryShareMapper::class);
		$this->shareMapper->method('insert')->willReturnArgument(0);
		$this->db = $this->createMock(IDBConnection::class);
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findMembership')->willReturnCallback(fn (int $projectId, string $userId) => match ($userId) {
			'alice' => TestMembers::admin(),
			'bob' => TestMembers::member(),
			default => null,
		});
		$memberMapper->method('findInProject')->willReturnCallback(fn (int $memberId) => $memberId === 1 ? TestMembers::admin() : TestMembers::member());
		$l10n = $this->createTranslatingL10n();
		$validator = new FixedEntryValidator($memberMapper, $this->createMock(CategoryMapper::class), new ExpenseShareValidator($memberMapper, $l10n), $l10n);
		$this->fixedEntryService = new FixedEntryService($this->fixedEntryMapper, $this->shareMapper, $validator, new ProjectAccess($memberMapper, $l10n), $this->db, $l10n);
	}

	public function testFindAllAttachesSharesToTheirEntries(): void {
		$this->fixedEntryMapper->method('findAllForProject')->willReturn([$this->createEntry(1), $this->createEntry(2, 11)]);
		$this->shareMapper->method('findAllForProject')->willReturn([FixedEntryShare::create(self::PROJECT_ID, 11, 2, null)]);

		[$first, $second] = $this->fixedEntryService->findAll(self::PROJECT_ID, 'bob');

		$this->assertSame([], $first->shares);
		$this->assertSame(2, $second->shares[0]->getMemberId());
	}

	public function testMemberCreatesOwnExpenseSharedWithOthers(): void {
		$this->db->expects($this->once())->method('commit');

		$details = $this->fixedEntryService->create(self::PROJECT_ID, 'bob', $this->rentPaidBy(2));

		$this->assertSame('monthly_expense', $details->entry->getType());
		$this->assertSame(2, $details->entry->getMemberId());
		$this->assertSame('percentage', $details->entry->getSplitMode());
		$this->assertSame([[1, 10, 2500], [2, 10, 7500]], array_map(
			fn (FixedEntryShare $share) => [$share->getMemberId(), $share->getFixedEntryId(), $share->getBasisPoints()],
			$details->shares,
		));
	}

	public function testIncomeHasNoSplitAndNoShares(): void {
		$this->shareMapper->expects($this->never())->method('insert');

		$details = $this->fixedEntryService->create(self::PROJECT_ID, 'bob', new FixedEntryInput('Salary', 250000, FixedEntryType::Income, 2));

		$this->assertNull($details->entry->getSplitMode());
		$this->assertSame([], $details->shares);
	}

	public function testMemberCannotCreateEntryPaidByOthers(): void {
		$this->fixedEntryMapper->expects($this->never())->method('insert');
		$this->expectException(AccessDeniedException::class);

		$this->fixedEntryService->create(self::PROJECT_ID, 'bob', $this->rentPaidBy(1));
	}

	public function testNonMemberCannotReadEntries(): void {
		$this->expectException(NotFoundException::class);

		$this->fixedEntryService->findAll(self::PROJECT_ID, 'mallory');
	}

	public function testMemberCannotUpdateEntryOfOthers(): void {
		$this->fixedEntryMapper->method('findInProject')->willReturn($this->createEntry(1));
		$this->expectException(AccessDeniedException::class);

		$this->fixedEntryService->update(self::PROJECT_ID, 10, 'bob', $this->rentPaidBy(2));
	}

	public function testUpdateAppliesInputAndReplacesShares(): void {
		$this->fixedEntryMapper->method('findInProject')->willReturn($this->createEntry(2));
		$this->shareMapper->expects($this->once())->method('deleteForEntry')->with(10);

		$details = $this->fixedEntryService->update(self::PROJECT_ID, 10, 'bob', new FixedEntryInput('Insurance', 5000, FixedEntryType::YearlyExpense, 2, null, ExpenseSplitMode::Equal, [new ExpenseShareInput(2)]));

		$this->assertSame('Insurance', $details->entry->getTitle());
		$this->assertSame(5000, $details->entry->getAmountCents());
		$this->assertSame('yearly_expense', $details->entry->getType());
		$this->assertSame('equal', $details->entry->getSplitMode());
		$this->assertCount(1, $details->shares);
	}

	public function testDeleteRemovesShares(): void {
		$this->fixedEntryMapper->method('findInProject')->willReturn($this->createEntry(1));
		$this->shareMapper->expects($this->once())->method('deleteForEntry')->with(10);

		$this->fixedEntryService->delete(self::PROJECT_ID, 10, 'alice');
	}

	public function testDeleteRejectsUnknownEntry(): void {
		$this->fixedEntryMapper->method('findInProject')->willReturn(null);
		$this->expectException(NotFoundException::class);

		$this->fixedEntryService->delete(self::PROJECT_ID, 10, 'alice');
	}

	private function rentPaidBy(int $payerMemberId): FixedEntryInput {
		return new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, $payerMemberId, null, ExpenseSplitMode::Percentage, [
			new ExpenseShareInput(1, 2500),
			new ExpenseShareInput(2, 7500),
		]);
	}

	private function createEntry(?int $memberId, int $id = 10): FixedEntry {
		$entry = new FixedEntry();
		$entry->setId($id);
		$entry->setProjectId(self::PROJECT_ID);
		$entry->setMemberId($memberId);
		return $entry;
	}
}
