<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;
use OCA\HouseholdAccountBook\Service\FixedEntryInputParser;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use PHPUnit\Framework\TestCase;

class FixedEntryInputParserTest extends TestCase {
	use CreatesTranslatingL10n;

	private FixedEntryInputParser $parser;

	protected function setUp(): void {
		$this->parser = new FixedEntryInputParser($this->createTranslatingL10n());
	}

	public function testTrimsTitleAndParsesType(): void {
		$input = $this->parser->parse('  Rent ', 95000, 'monthly_expense', null);

		$this->assertSame('Rent', $input->title);
		$this->assertSame(FixedEntryType::MonthlyExpense, $input->type);
		$this->assertNull($input->memberId);
		$this->assertNull($input->categoryId);
	}

	public function testKeepsCategory(): void {
		$input = $this->parser->parse('Rent', 95000, 'monthly_expense', 2, 7);

		$this->assertSame(7, $input->categoryId);
	}

	public function testRejectsUnknownTypeWithTranslatedMessage(): void {
		$this->expectException(InvalidFixedEntryException::class);
		$this->expectExceptionMessage('Unknown entry type: weekly_expense');

		$this->parser->parse('Rent', 95000, 'weekly_expense', null);
	}
}
