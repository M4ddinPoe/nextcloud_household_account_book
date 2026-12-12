<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Service\BasisPointsAllocation;
use PHPUnit\Framework\TestCase;

class BasisPointsAllocationTest extends TestCase {
	public function testScalesRemainingPercentagesUpToHundred(): void {
		$this->assertSame([5000, 5000], BasisPointsAllocation::proportionally([2500, 2500]));
		$this->assertSame([7500, 2500], BasisPointsAllocation::proportionally([3000, 1000]));
	}

	public function testGivesLeftoverBasisPointsToLargestRemaindersAndEarlierOnTies(): void {
		$this->assertSame([3334, 3333, 3333], BasisPointsAllocation::proportionally([1, 1, 1]));
		$this->assertSame([6667, 3333], BasisPointsAllocation::proportionally([2, 1]));
	}

	public function testKeepsASingleWeightAtHundredPercent(): void {
		$this->assertSame([10000], BasisPointsAllocation::proportionally([1234]));
	}

	public function testReturnsNothingForNoWeights(): void {
		$this->assertSame([], BasisPointsAllocation::proportionally([]));
	}

	public function testSplitsEquallyWhenAllWeightsAreZero(): void {
		$this->assertSame([5000, 5000], BasisPointsAllocation::proportionally([0, 0]));
	}
}
