<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Exception\InvalidExpenseException;
use OCP\IL10N;

/**
 * Turns the requested participants of a variable or fixed expense into share inputs.
 * Basis points are kept only for an unequal split.
 */
class ShareInputParser {
	public function __construct(
		private IL10N $l10n,
	) {
	}

	/**
	 * @param array<array-key, mixed> $shares
	 * @return list<ExpenseShareInput>
	 */
	public function parse(array $shares, ExpenseSplitMode $mode): array {
		return array_values(array_map(fn (mixed $share) => $this->parseShare($share, $mode), $shares));
	}

	private function parseShare(mixed $share, ExpenseSplitMode $mode): ExpenseShareInput {
		$memberId = is_array($share) ? ($share['memberId'] ?? null) : null;
		$basisPoints = is_array($share) ? ($share['basisPoints'] ?? null) : null;
		if (!is_int($memberId) || ($basisPoints !== null && !is_int($basisPoints))) {
			throw new InvalidExpenseException($this->l10n->t('The participants of the expense are invalid.'));
		}
		return new ExpenseShareInput($memberId, $mode === ExpenseSplitMode::Percentage ? $basisPoints : null);
	}
}
