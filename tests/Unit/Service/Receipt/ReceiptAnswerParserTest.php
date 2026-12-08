<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Receipt;

use OCA\HouseholdAccountBook\Service\Receipt\ReceiptAnswerParser;
use PHPUnit\Framework\TestCase;

class ReceiptAnswerParserTest extends TestCase {
	public function testReadsDateTotalAndMerchantFromJsonInACodeBlock(): void {
		$fields = (new ReceiptAnswerParser())->parse("Here you go:\n```json\n{\"date\": \"2026-12-05\", \"total\": \"23.45\", \"merchant\": \" REWE \"}\n```");

		$this->assertSame(['date' => '2026-12-05', 'amountCents' => 2345, 'merchant' => 'REWE'], $fields->jsonSerialize());
	}

	public function testAcceptsNumbersAndDecimalCommasAsTotal(): void {
		$parser = new ReceiptAnswerParser();

		$this->assertSame(1250, $parser->parse('{"total": 12.5}')->amountCents);
		$this->assertSame(899, $parser->parse('{"total": "8,99"}')->amountCents);
	}

	public function testIgnoresValuesThatCannotBeUsed(): void {
		$fields = (new ReceiptAnswerParser())->parse('{"date": "05.12.2026", "total": "-3.00", "merchant": ""}');

		$this->assertSame(['date' => null, 'amountCents' => null, 'merchant' => null], $fields->jsonSerialize());
	}

	public function testReturnsNothingForAnswersWithoutJson(): void {
		$fields = (new ReceiptAnswerParser())->parse('I cannot read this receipt.');

		$this->assertNull($fields->date);
		$this->assertNull($fields->amountCents);
	}

	public function testRejectsDatesThatDoNotExist(): void {
		$this->assertNull((new ReceiptAnswerParser())->parse('{"date": "2026-02-30"}')->date);
	}
}
