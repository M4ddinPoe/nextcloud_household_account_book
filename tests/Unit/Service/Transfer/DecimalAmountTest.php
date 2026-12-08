<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Service\Transfer\DecimalAmount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DecimalAmountTest extends TestCase {
	#[DataProvider('provideAmounts')]
	public function testConvertsDecimalTextToCents(string $amount, ?int $expectedCents): void {
		$this->assertSame($expectedCents, DecimalAmount::toCents($amount));
	}

	/**
	 * @return array<string, array{string, int|null}>
	 */
	public static function provideAmounts(): array {
		return [
			'whole number' => ['10', 1000],
			'one decimal' => ['12.5', 1250],
			'rounds half up' => ['12.345', 1235],
			'rounds down' => ['0.994', 99],
			'negative' => ['-3.2', -320],
			'trailing point' => ['7.', 700],
			'no number' => ['abc', null],
			'exponent' => ['1.0E+25', null],
		];
	}
}
