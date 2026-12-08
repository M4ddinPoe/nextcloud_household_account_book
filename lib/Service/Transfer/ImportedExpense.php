<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;

final class ImportedExpense {
	/**
	 * @param list<ImportedShare> $shares
	 */
	public function __construct(
		public readonly string $title,
		public readonly int $amountCents,
		public readonly DateTimeImmutable $date,
		public readonly string $payerKey,
		public readonly ?string $categoryKey,
		public readonly ExpenseSplitMode $splitMode,
		public readonly array $shares,
	) {
	}
}
