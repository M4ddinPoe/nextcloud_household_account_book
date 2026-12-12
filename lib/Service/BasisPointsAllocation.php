<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

/**
 * Divides 100 % (10000 basis points) in proportion to weights without losing a basis point:
 * everyone gets the rounded down part, the rest goes to the largest remainders, ties to the earlier weight.
 */
final class BasisPointsAllocation {
	public const FULL_BASIS_POINTS = 10_000;

	/**
	 * @param list<int> $weights non-negative weights; if they are all zero, everyone gets the same part
	 * @return list<int> basis points in the order of the weights, adding up to 10000; empty without weights
	 */
	public static function proportionally(array $weights): array {
		if ($weights === []) {
			return [];
		}
		if (array_sum($weights) <= 0) {
			$weights = array_fill(0, count($weights), 1);
		}
		$totalWeight = array_sum($weights);
		$basisPoints = [];
		$remainders = [];
		foreach ($weights as $index => $weight) {
			$basisPoints[$index] = intdiv($weight * self::FULL_BASIS_POINTS, $totalWeight);
			$remainders[$index] = ($weight * self::FULL_BASIS_POINTS) % $totalWeight;
		}
		arsort($remainders, SORT_NUMERIC);
		$missing = self::FULL_BASIS_POINTS - array_sum($basisPoints);
		foreach (array_slice(array_keys($remainders), 0, $missing) as $index) {
			$basisPoints[$index]++;
		}
		return array_values($basisPoints);
	}
}
