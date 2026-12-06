<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;
use OCA\HouseholdAccountBook\Service\FixedEntryInput;
use PHPUnit\Framework\TestCase;

class FixedEntryInputTest extends TestCase {
	public function testFromRequestTrimsTitleAndParsesType(): void {
		$input = FixedEntryInput::fromRequest('  Rent ', 95000, 'monthly_expense', null);

		$this->assertSame('Rent', $input->title);
		$this->assertSame(FixedEntryType::MonthlyExpense, $input->type);
		$this->assertNull($input->memberId);
	}

	public function testFromRequestRejectsUnknownType(): void {
		$this->expectException(InvalidFixedEntryException::class);

		FixedEntryInput::fromRequest('Rent', 95000, 'weekly_expense', null);
	}
}
