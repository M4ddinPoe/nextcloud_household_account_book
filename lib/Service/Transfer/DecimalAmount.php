<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

/**
 * Converts decimal amounts like "12.5" to cents without floating point arithmetic.
 */
final class DecimalAmount {
	private const PATTERN = '/^(-?)(\d+)(?:\.(\d*))?$/';

	/**
	 * @return int|null cents, rounded half up to whole cents; null if the text is no decimal number
	 */
	public static function toCents(string $amount): ?int {
		if (preg_match(self::PATTERN, trim($amount), $parts) !== 1) {
			return null;
		}
		$fraction = str_pad($parts[3] ?? '', 3, '0');
		$cents = (int)$parts[2] * 100 + (int)substr($fraction, 0, 2) + ((int)$fraction[2] >= 5 ? 1 : 0);
		return $parts[1] === '-' ? -$cents : $cents;
	}
}
