<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseMapper;
use OCA\HouseholdAccountBook\Db\ExpenseShare;
use OCA\HouseholdAccountBook\Db\ExpenseShareMapper;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryShare;
use OCA\HouseholdAccountBook\Db\FixedEntryShareMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCA\HouseholdAccountBook\Service\Transfer\ExportFileParser;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedCategory;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedFixedEntry;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedMember;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedShare;
use OCA\HouseholdAccountBook\Service\Transfer\ProjectExporter;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\TestCase;

class ProjectExporterTest extends TestCase {
	use CreatesTranslatingL10n;

	private const PROJECT_ID = TestMembers::PROJECT_ID;

	private ProjectExporter $exporter;

	protected function setUp(): void {
		$project = new Project();
		$project->setTitle('Family: home/away');
		$projectMapper = $this->createMock(ProjectMapper::class);
		$projectMapper->method('findById')->willReturn($project);
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findAllForProject')->willReturn([TestMembers::admin(), TestMembers::member()]);
		$memberMapper->method('findMembership')->willReturnCallback(fn (int $projectId, string $userId) => $userId === 'alice' ? TestMembers::admin() : TestMembers::member());
		$categoryMapper = $this->createMock(CategoryMapper::class);
		$categoryMapper->method('findAllForProject')->willReturn([$this->category(7, null, 'Life'), $this->category(8, 7, 'Rent')]);
		$fixedEntryMapper = $this->createMock(FixedEntryMapper::class);
		$fixedEntryMapper->method('findAllForProject')->willReturn([$this->fixedEntry()]);
		$fixedEntryShareMapper = $this->createMock(FixedEntryShareMapper::class);
		$fixedEntryShareMapper->method('findAllForProject')->willReturn([
			FixedEntryShare::create(self::PROJECT_ID, 20, 1, 6000),
			FixedEntryShare::create(self::PROJECT_ID, 20, 2, 4000),
		]);
		$expenseMapper = $this->createMock(ExpenseMapper::class);
		$expenseMapper->method('findAllForProject')->willReturn([$this->expense()]);
		$shareMapper = $this->createMock(ExpenseShareMapper::class);
		$shareMapper->method('findAllForProject')->willReturn([
			ExpenseShare::create(self::PROJECT_ID, 30, 1, 2500),
			ExpenseShare::create(self::PROJECT_ID, 30, 2, 7500),
		]);
		$timeFactory = $this->createMock(ITimeFactory::class);
		$timeFactory->method('now')->willReturn(new DateTimeImmutable('2026-12-08T10:00:00+00:00'));
		$access = new ProjectAccess($memberMapper, $this->createTranslatingL10n());
		$this->exporter = new ProjectExporter($projectMapper, $memberMapper, $categoryMapper, $fixedEntryMapper, $fixedEntryShareMapper, $expenseMapper, $shareMapper, $access, $timeFactory);
	}

	public function testNamesTheFileAfterTheProjectAndDayWithoutForbiddenCharacters(): void {
		$this->assertSame('Family- home-away 2026-12-08.json', $this->exporter->export(self::PROJECT_ID, 'alice')->fileName());
	}

	public function testExportedFileCanBeReadAgain(): void {
		$content = $this->exporter->export(self::PROJECT_ID, 'alice')->content();

		$data = (new ExportFileParser($this->createTranslatingL10n()))->parse($content);

		$this->assertEquals([new ImportedMember('1', 'alice', 'Alice'), new ImportedMember('2', 'bob', 'Bob')], $data->members);
		$this->assertEquals([new ImportedCategory('7', null, 'Life'), new ImportedCategory('8', '7', 'Rent')], $data->categories);
		$this->assertEquals([new ImportedFixedEntry('Rent', 95000, FixedEntryType::MonthlyExpense, '2', '8', ExpenseSplitMode::Percentage, [new ImportedShare('1', 6000), new ImportedShare('2', 4000)])], $data->fixedEntries);
		$expense = $data->expenses[0];
		$this->assertSame(['Pizza', 3000, '2026-11-03', '2', ExpenseSplitMode::Percentage], [$expense->title, $expense->amountCents, $expense->date->format('Y-m-d'), $expense->payerKey, $expense->splitMode]);
		$this->assertEquals([new ImportedShare('1', 2500), new ImportedShare('2', 7500)], $expense->shares);
	}

	public function testOnlyTheAdminMayExport(): void {
		$this->expectException(AccessDeniedException::class);

		$this->exporter->export(self::PROJECT_ID, 'bob');
	}

	private function category(int $id, ?int $parentId, string $name): Category {
		$category = Category::create(self::PROJECT_ID, $parentId, $name);
		$category->setId($id);
		return $category;
	}

	private function fixedEntry(): FixedEntry {
		$entry = new FixedEntry();
		$entry->setId(20);
		$entry->setMemberId(2);
		$entry->setSplitMode(ExpenseSplitMode::Percentage->value);
		$entry->setTitle('Rent');
		$entry->setAmountCents(95000);
		$entry->setType(FixedEntryType::MonthlyExpense->value);
		$entry->setCategoryId(8);
		return $entry;
	}

	private function expense(): Expense {
		$expense = new Expense();
		$expense->setId(30);
		$expense->setTitle('Pizza');
		$expense->setAmountCents(3000);
		$expense->setExpenseDate(new DateTimeImmutable('2026-11-03'));
		$expense->setPayerMemberId(2);
		$expense->setSplitMode(ExpenseSplitMode::Percentage->value);
		return $expense;
	}
}
