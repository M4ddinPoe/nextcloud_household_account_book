<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Exception\InvalidExpenseException;
use OCA\HouseholdAccountBook\Service\ExpenseInputParser;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\ShareInputParser;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExpenseInputParserTest extends TestCase {
	use CreatesTranslatingL10n;

	private ExpenseInputParser $parser;

	protected function setUp(): void {
		$this->parser = new ExpenseInputParser(new ShareInputParser($this->createTranslatingL10n()), $this->createTranslatingL10n());
	}

	public function testParsesExpenseWithPercentages(): void {
		$input = $this->parser->parse(' Groceries ', 4250, 3, '2026-12-07', 1, 'percentage', [
			['memberId' => 1, 'basisPoints' => 7000],
			['memberId' => 2, 'basisPoints' => 3000],
		]);

		$this->assertSame('Groceries', $input->title);
		$this->assertSame('2026-12-07', $input->date->format('Y-m-d'));
		$this->assertSame(ExpenseSplitMode::Percentage, $input->splitMode);
		$this->assertEquals([new ExpenseShareInput(1, 7000), new ExpenseShareInput(2, 3000)], $input->shares);
	}

	public function testEqualSplitIgnoresPercentages(): void {
		$input = $this->parser->parse('Pizza', 3000, null, '2026-12-07', 1, 'equal', [['memberId' => 1, 'basisPoints' => 5000]]);

		$this->assertEquals([new ExpenseShareInput(1, null)], $input->shares);
	}

	public function testRejectsUnknownSplitMode(): void {
		$this->expectExceptionMessage('Unknown split mode: thirds');

		$this->parser->parse('Pizza', 3000, null, '2026-12-07', 1, 'thirds', []);
	}

	#[DataProvider('provideInvalidDates')]
	public function testRejectsInvalidDates(string $date): void {
		$this->expectException(InvalidExpenseException::class);
		$this->expectExceptionMessage('Please enter a valid date.');

		$this->parser->parse('Pizza', 3000, null, $date, 1, 'equal', []);
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function provideInvalidDates(): iterable {
		yield 'empty' => [''];
		yield 'with time' => ['2026-12-07 10:00'];
		yield 'not existing' => ['2026-02-30'];
		yield 'german notation' => ['07.12.2026'];
	}

	#[DataProvider('provideInvalidShares')]
	public function testRejectsMalformedShares(mixed $share): void {
		$this->expectExceptionMessage('The participants of the expense are invalid.');

		$this->parser->parse('Pizza', 3000, null, '2026-12-07', 1, 'percentage', [$share]);
	}

	/**
	 * @return iterable<string, array{mixed}>
	 */
	public static function provideInvalidShares(): iterable {
		yield 'no array' => [1];
		yield 'missing member' => [['basisPoints' => 100]];
		yield 'member as text' => [['memberId' => '1']];
		yield 'percentage as float' => [['memberId' => 1, 'basisPoints' => 33.3]];
	}
}
