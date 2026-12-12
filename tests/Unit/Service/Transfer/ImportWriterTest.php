<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidExpenseException;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\ExpenseDetails;
use OCA\HouseholdAccountBook\Service\ExpenseInput;
use OCA\HouseholdAccountBook\Service\ExpenseService;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\FixedEntryDetails;
use OCA\HouseholdAccountBook\Service\FixedEntryInput;
use OCA\HouseholdAccountBook\Service\FixedEntryService;
use OCA\HouseholdAccountBook\Service\Transfer\ImportData;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedCategoryMatcher;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedExpense;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedFixedEntry;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedMemberMatcher;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedShare;
use OCA\HouseholdAccountBook\Service\Transfer\ImportWriter;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ImportWriterTest extends TestCase {
	use CreatesTranslatingL10n;

	private const PROJECT_ID = TestMembers::PROJECT_ID;

	private FixedEntryService&MockObject $fixedEntryService;
	private ExpenseService&MockObject $expenseService;
	private ImportWriter $writer;

	protected function setUp(): void {
		$memberMatcher = $this->createMock(ImportedMemberMatcher::class);
		$memberMatcher->method('match')->willReturn(['m1' => 1, 'm2' => 2]);
		$categoryMatcher = $this->createMock(ImportedCategoryMatcher::class);
		$categoryMatcher->method('match')->willReturn(['c1' => 7]);
		$this->fixedEntryService = $this->createMock(FixedEntryService::class);
		$this->expenseService = $this->createMock(ExpenseService::class);
		$this->writer = new ImportWriter($memberMatcher, $categoryMatcher, $this->fixedEntryService, $this->expenseService, $this->createTranslatingL10n());
	}

	public function testCreatesEntriesWithTheMatchedMembersAndCategories(): void {
		$date = new DateTimeImmutable('2026-11-03');
		$this->fixedEntryService->expects($this->once())->method('create')
			->with(self::PROJECT_ID, 'alice', new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, 1, 7, ExpenseSplitMode::Percentage, [new ExpenseShareInput(1, 6000), new ExpenseShareInput(2, 4000)]))
			->willReturn(new FixedEntryDetails(new FixedEntry(), []));
		$this->expenseService->expects($this->once())->method('create')
			->with(self::PROJECT_ID, 'alice', new ExpenseInput('Pizza', 3000, null, $date, 2, ExpenseSplitMode::Equal, [new ExpenseShareInput(1), new ExpenseShareInput(2)]))
			->willReturn(new ExpenseDetails(new Expense(), []));

		$summary = $this->writer->write(self::PROJECT_ID, 'alice', new ImportData([], [], [
			new ImportedFixedEntry(' Rent ', 95000, FixedEntryType::MonthlyExpense, 'm1', 'c1', ExpenseSplitMode::Percentage, [new ImportedShare('m1', 6000), new ImportedShare('m2', 4000)]),
		], [
			new ImportedExpense('Pizza', 3000, $date, 'm2', null, ExpenseSplitMode::Equal, [new ImportedShare('m1'), new ImportedShare('m2')]),
		], 3));

		$this->assertSame(['createdMembers' => [], 'createdCategories' => [], 'fixedEntries' => 1, 'expenses' => 1, 'skipped' => 3], $summary->jsonSerialize());
	}

	public function testNamesTheEntryThatIsRejected(): void {
		$this->expenseService->method('create')->willThrowException(new InvalidExpenseException('The amount must be greater than zero.'));
		$this->expectException(InvalidTransferException::class);
		$this->expectExceptionMessage('The entry "Pizza" could not be imported: The amount must be greater than zero.');

		$this->writer->write(self::PROJECT_ID, 'alice', new ImportData([], [], [], [
			new ImportedExpense('Pizza', 0, new DateTimeImmutable('2026-11-03'), 'm2', null, ExpenseSplitMode::Equal, [new ImportedShare('m1')]),
		]));
	}

	public function testRejectsReferencesToMembersMissingInTheFile(): void {
		$this->expectException(InvalidTransferException::class);
		$this->expectExceptionMessage('The file refers to a member that it does not contain.');

		$this->writer->write(self::PROJECT_ID, 'alice', new ImportData([], [], [new ImportedFixedEntry('Phone', 1999, FixedEntryType::MonthlyExpense, 'm9', null)], []));
	}
}
