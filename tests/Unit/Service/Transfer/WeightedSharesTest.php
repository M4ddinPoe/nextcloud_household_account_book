<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Service\Transfer\ImportedShare;
use OCA\HouseholdAccountBook\Service\Transfer\WeightedShares;
use PHPUnit\Framework\TestCase;

class WeightedSharesTest extends TestCase {
	public function testEqualWeightsBecomeAnEqualSplit(): void {
		$shares = WeightedShares::fromWeights(['Alice' => 2.0, 'Bob' => 2.0]);

		$this->assertEquals([new ImportedShare('Alice'), new ImportedShare('Bob')], $shares);
		$this->assertTrue(WeightedShares::isEqualSplit($shares));
	}

	public function testDifferentWeightsBecomePercentagesOfExactlyHundredPercent(): void {
		$shares = WeightedShares::fromWeights(['Alice' => 1.0, 'Bob' => 2.0]);

		$this->assertEquals([new ImportedShare('Alice', 3333), new ImportedShare('Bob', 6667)], $shares);
		$this->assertFalse(WeightedShares::isEqualSplit($shares));
	}

	public function testThreeEqualThirdsOfDifferentWeightsAddUpToHundredPercent(): void {
		$shares = WeightedShares::fromWeights(['Alice' => 1.0, 'Bob' => 1.0, 'Carol' => 1.0, 'Dave' => 3.0]);

		$this->assertSame(10_000, array_sum(array_map(fn (ImportedShare $share) => $share->basisPoints, $shares)));
	}

	public function testMembersWithoutWeightDoNotShareTheBill(): void {
		$shares = WeightedShares::fromWeights(['Alice' => 0.0, 'Bob' => 1.0]);

		$this->assertEquals([new ImportedShare('Bob')], $shares);
	}

	public function testOnlyZeroWeightsAreSplitEqually(): void {
		$shares = WeightedShares::fromWeights(['Alice' => 0.0, 'Bob' => 0.0]);

		$this->assertEquals([new ImportedShare('Alice'), new ImportedShare('Bob')], $shares);
	}
}
