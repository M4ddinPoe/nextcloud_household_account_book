<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\FixedEntryInputParser;
use OCA\HouseholdAccountBook\Service\ShareInputParser;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use PHPUnit\Framework\TestCase;

class FixedEntryInputParserTest extends TestCase {
	use CreatesTranslatingL10n;

	private FixedEntryInputParser $parser;

	protected function setUp(): void {
		$l10n = $this->createTranslatingL10n();
		$this->parser = new FixedEntryInputParser(new ShareInputParser($l10n), $l10n);
	}

	public function testTrimsTitleAndParsesTypeAndShares(): void {
		$input = $this->parser->parse('  Rent ', 95000, 'monthly_expense', 1, null, 'equal', [['memberId' => 1], ['memberId' => 2]]);

		$this->assertSame('Rent', $input->title);
		$this->assertSame(FixedEntryType::MonthlyExpense, $input->type);
		$this->assertSame(1, $input->payerMemberId);
		$this->assertNull($input->categoryId);
		$this->assertSame(ExpenseSplitMode::Equal, $input->splitMode);
		$this->assertEquals([new ExpenseShareInput(1), new ExpenseShareInput(2)], $input->shares);
	}

	public function testKeepsPercentagesOfUnequalSplit(): void {
		$input = $this->parser->parse('Rent', 95000, 'yearly_expense', 2, 7, 'percentage', [['memberId' => 1, 'basisPoints' => 7000], ['memberId' => 2, 'basisPoints' => 3000]]);

		$this->assertSame(7, $input->categoryId);
		$this->assertEquals([new ExpenseShareInput(1, 7000), new ExpenseShareInput(2, 3000)], $input->shares);
	}

	public function testIgnoresSplitOfIncome(): void {
		$input = $this->parser->parse('Salary', 300000, 'income', 1, null, 'equal', [['memberId' => 1]]);

		$this->assertNull($input->splitMode);
		$this->assertSame([], $input->shares);
	}

	public function testRejectsExpenseWithoutSplitMode(): void {
		$this->expectException(InvalidFixedEntryException::class);
		$this->expectExceptionMessage('Unknown split mode: ');

		$this->parser->parse('Rent', 95000, 'monthly_expense', 1);
	}

	public function testRejectsUnknownTypeWithTranslatedMessage(): void {
		$this->expectException(InvalidFixedEntryException::class);
		$this->expectExceptionMessage('Unknown entry type: weekly_expense');

		$this->parser->parse('Rent', 95000, 'weekly_expense', null);
	}
}
