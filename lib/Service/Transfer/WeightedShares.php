<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

/**
 * Turns Cospend member weights into the participants of an expense: equal weights become an equal split,
 * different weights percentages in basis points that add up to exactly 100 %.
 */
final class WeightedShares {
	private const FULL_BASIS_POINTS = 10_000;

	/**
	 * @param array<string, float> $weights weight by member key, participants of one bill
	 * @return list<ImportedShare> basis points are null for an equal split
	 */
	public static function fromWeights(array $weights): array {
		$positiveWeights = array_filter($weights, fn (float $weight) => $weight > 0);
		if ($positiveWeights === [] || count(array_unique($positiveWeights, SORT_REGULAR)) === 1) {
			$equalKeys = $positiveWeights === [] ? array_keys($weights) : array_keys($positiveWeights);
			return array_map(fn (string|int $key) => new ImportedShare((string)$key), $equalKeys);
		}
		return self::percentages($positiveWeights);
	}

	/**
	 * Rounds down every share and gives the remaining basis points to the largest remainders.
	 *
	 * @param array<string, float> $weights
	 * @return list<ImportedShare>
	 */
	private static function percentages(array $weights): array {
		$total = (float)array_sum($weights);
		$basisPoints = [];
		$remainders = [];
		foreach ($weights as $key => $weight) {
			$exact = $weight / $total * (float)self::FULL_BASIS_POINTS;
			$basisPoints[$key] = max(1, (int)floor($exact));
			$remainders[$key] = $exact - floor($exact);
		}
		arsort($remainders);
		$missing = self::FULL_BASIS_POINTS - array_sum($basisPoints);
		foreach (array_slice(array_keys($remainders), 0, max(0, $missing)) as $key) {
			$basisPoints[$key]++;
		}
		return array_map(fn (string|int $key) => new ImportedShare((string)$key, $basisPoints[$key]), array_keys($weights));
	}

	public static function isEqualSplit(array $shares): bool {
		return $shares !== [] && $shares[0]->basisPoints === null;
	}
}
