<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\Transfer\CospendBillConverter;
use OCA\HouseholdAccountBook\Service\Transfer\CospendCsvParser;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedCategory;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedExpense;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedMember;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedShare;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use PHPUnit\Framework\TestCase;

class CospendCsvParserTest extends TestCase {
	use CreatesTranslatingL10n;

	private const EXPORT = <<<'CSV'
		name,weight,active,color
		"Alice",1,1,"#ff0000"
		"Bob",2,1,"#00ff00"
		"Carol",1,0,"#0000ff"
		"Dave",1,1,"#000000"

		what,amount,date,timestamp,payer_name,payer_weight,payer_active,owers,repeat,repeatfreq,repeatallactive,repeatuntil,categoryid,paymentmode,paymentmodeid,comment,deleted
		"Pizza",30,2026-11-03,1793700000,"Alice",1,1,"Alice,Bob",n,1,0,,5,c,1,"",0
		"Groceries ""big""",12.345,2026-11-04,1793786400,"Bob",2,1,"Alice,Carol",n,1,0,,0,c,1,"",0
		"Old",5,2026-11-05,1793872800,"Bob",2,1,"Bob",n,1,0,,0,c,1,"",1
		"Payback",10,2026-11-06,1793959200,"Bob",2,1,"Alice",n,1,0,,-11,n,0,"",0

		categoryname,categoryid,icon,color
		"Food",5,"🍕","#ffaa00"
		"Travel",6,"✈","#00aaff"
		CSV;

	private CospendCsvParser $parser;

	protected function setUp(): void {
		$l10n = $this->createTranslatingL10n();
		$this->parser = new CospendCsvParser(new CospendBillConverter($l10n), $l10n);
	}

	public function testImportsBillsAsExpensesWithWeightedShares(): void {
		$expenses = $this->parser->parse(self::EXPORT)->expenses;

		$this->assertSame(['Pizza', 'Groceries "big"', 'Payback'], array_map(fn (ImportedExpense $expense) => $expense->title, $expenses));
		$this->assertSame(3000, $expenses[0]->amountCents);
		$this->assertSame('2026-11-03', $expenses[0]->date->format('Y-m-d'));
		$this->assertSame('Alice', $expenses[0]->payerKey);
		$this->assertSame(ExpenseSplitMode::Percentage, $expenses[0]->splitMode);
		$this->assertEquals([new ImportedShare('Alice', 3333), new ImportedShare('Bob', 6667)], $expenses[0]->shares);
		$this->assertSame(1235, $expenses[1]->amountCents);
		$this->assertSame(ExpenseSplitMode::Equal, $expenses[1]->splitMode);
	}

	public function testKeepsOnlyUsedCategoriesAndImportsReimbursementsWithoutCategory(): void {
		$data = $this->parser->parse(self::EXPORT);

		$this->assertEquals([new ImportedCategory('category:5', null, 'Food')], $data->categories);
		$this->assertSame('category:5', $data->expenses[0]->categoryKey);
		$this->assertNull($data->expenses[1]->categoryKey);
		$this->assertNull($data->expenses[2]->categoryKey);
	}

	public function testTakesOverOnlyMembersOfImportedBillsAndCountsDeletedBillsAsSkipped(): void {
		$data = $this->parser->parse(self::EXPORT);

		$this->assertEquals([new ImportedMember('Alice', null, 'Alice'), new ImportedMember('Bob', null, 'Bob'), new ImportedMember('Carol', null, 'Carol')], $data->members);
		$this->assertSame(1, $data->skippedCount);
		$this->assertSame([], $data->fixedEntries);
	}

	public function testRejectsFilesWithoutBills(): void {
		$this->expectException(InvalidTransferException::class);
		$this->expectExceptionMessage('The file is not a Cospend CSV export.');

		$this->parser->parse("name,weight,active,color\n\"Alice\",1,1,\"#ff0000\"\n");
	}
}
