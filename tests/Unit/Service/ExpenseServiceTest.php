<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseMapper;
use OCA\HouseholdAccountBook\Db\ExpenseShare;
use OCA\HouseholdAccountBook\Db\ExpenseShareMapper;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\ExpenseInput;
use OCA\HouseholdAccountBook\Service\ExpenseService;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\ExpenseShareValidator;
use OCA\HouseholdAccountBook\Service\ExpenseValidator;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use OCP\IDBConnection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ExpenseServiceTest extends TestCase {
	use CreatesTranslatingL10n;

	private const PROJECT_ID = TestMembers::PROJECT_ID;

	private ExpenseMapper&MockObject $expenseMapper;
	private ExpenseShareMapper&MockObject $shareMapper;
	private IDBConnection&MockObject $db;
	private ExpenseService $service;
	private bool $failSavingShares = false;

	protected function setUp(): void {
		$this->expenseMapper = $this->createMock(ExpenseMapper::class);
		$this->expenseMapper->method('insert')->willReturnCallback(function (Expense $expense) {
			$expense->setId(10);
			return $expense;
		});
		$this->expenseMapper->method('update')->willReturnArgument(0);
		$this->expenseMapper->method('delete')->willReturnArgument(0);
		$this->shareMapper = $this->createMock(ExpenseShareMapper::class);
		$this->shareMapper->method('insert')->willReturnCallback(fn (ExpenseShare $share) => $this->failSavingShares
			? throw new \RuntimeException('database gone')
			: $share);
		$this->db = $this->createMock(IDBConnection::class);
		$memberMapper = $this->createMemberMapper();
		$l10n = $this->createTranslatingL10n();
		$validator = new ExpenseValidator($memberMapper, $this->createMock(CategoryMapper::class), new ExpenseShareValidator($memberMapper, $l10n), $l10n);
		$this->service = new ExpenseService($this->expenseMapper, $this->shareMapper, $validator, new ProjectAccess($memberMapper, $l10n), $this->db, $l10n);
	}

	public function testFindAllAttachesSharesToTheirExpenses(): void {
		$this->expenseMapper->method('findAllForProject')->willReturn([$this->expense(10, 1), $this->expense(11, 2)]);
		$this->shareMapper->method('findAllForProject')->willReturn([
			ExpenseShare::create(self::PROJECT_ID, 10, 1, null),
			ExpenseShare::create(self::PROJECT_ID, 10, 2, null),
		]);

		$details = $this->service->findAll(self::PROJECT_ID, 'bob');

		$this->assertCount(2, $details[0]->shares);
		$this->assertSame([], $details[1]->shares);
	}

	public function testNonMemberCannotReadExpenses(): void {
		$this->expectException(NotFoundException::class);

		$this->service->findAll(self::PROJECT_ID, 'mallory');
	}

	public function testCreateSavesExpenseAndSharesInOneTransaction(): void {
		$this->db->expects($this->once())->method('beginTransaction');
		$this->db->expects($this->once())->method('commit');

		$details = $this->service->create(self::PROJECT_ID, 'bob', $this->input(2));

		$this->assertSame('2026-12-07', $details->expense->formattedDate());
		$this->assertSame('percentage', $details->expense->getSplitMode());
		$this->assertSame([[10, 1, 7000], [10, 2, 3000]], array_map(
			fn (ExpenseShare $share) => [$share->getExpenseId(), $share->getMemberId(), $share->getBasisPoints()],
			$details->shares,
		));
	}

	public function testMemberCannotCreateExpensePaidByOthers(): void {
		$this->expenseMapper->expects($this->never())->method('insert');
		$this->expectException(AccessDeniedException::class);

		$this->service->create(self::PROJECT_ID, 'bob', $this->input(1));
	}

	public function testCreateRollsBackWhenSavingSharesFails(): void {
		$this->failSavingShares = true;
		$this->db->expects($this->once())->method('rollBack');
		$this->expectException(\RuntimeException::class);

		$this->service->create(self::PROJECT_ID, 'alice', $this->input(1));
	}

	public function testUpdateReplacesShares(): void {
		$this->expenseMapper->method('findInProject')->willReturn($this->expense(10, 2));
		$this->shareMapper->expects($this->once())->method('deleteForExpense')->with(10);
		$this->shareMapper->expects($this->exactly(2))->method('insert');

		$details = $this->service->update(self::PROJECT_ID, 10, 'bob', $this->input(2));

		$this->assertSame('Groceries', $details->expense->getTitle());
	}

	public function testMemberCannotUpdateExpensePaidByOthers(): void {
		$this->expenseMapper->method('findInProject')->willReturn($this->expense(10, 1));
		$this->expectException(AccessDeniedException::class);

		$this->service->update(self::PROJECT_ID, 10, 'bob', $this->input(2));
	}

	public function testAdminDeletesExpenseWithItsShares(): void {
		$this->expenseMapper->method('findInProject')->willReturn($this->expense(10, 2));
		$this->shareMapper->expects($this->once())->method('deleteForExpense')->with(10);
		$this->expenseMapper->expects($this->once())->method('delete');

		$this->service->delete(self::PROJECT_ID, 10, 'alice');
	}

	public function testDeleteRejectsUnknownExpense(): void {
		$this->expenseMapper->method('findInProject')->willReturn(null);
		$this->expectException(NotFoundException::class);

		$this->service->delete(self::PROJECT_ID, 10, 'alice');
	}

	private function input(int $payerMemberId): ExpenseInput {
		return new ExpenseInput('Groceries', 4250, null, new DateTimeImmutable('2026-12-07'), $payerMemberId, ExpenseSplitMode::Percentage, [
			new ExpenseShareInput(1, 7000),
			new ExpenseShareInput(2, 3000),
		]);
	}

	private function expense(int $id, int $payerMemberId): Expense {
		$expense = new Expense();
		$expense->setId($id);
		$expense->setProjectId(self::PROJECT_ID);
		$expense->setPayerMemberId($payerMemberId);
		return $expense;
	}

	private function createMemberMapper(): MemberMapper&MockObject {
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findMembership')->willReturnCallback(fn (int $projectId, string $userId) => match ($userId) {
			'alice' => TestMembers::admin(),
			'bob' => TestMembers::member(),
			default => null,
		});
		$memberMapper->method('findInProject')->willReturnCallback(fn (int $memberId) => $memberId === 1 ? TestMembers::admin() : TestMembers::member());
		return $memberMapper;
	}
}
