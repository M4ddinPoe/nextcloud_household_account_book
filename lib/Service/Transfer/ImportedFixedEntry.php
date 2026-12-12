<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntryType;

/**
 * A fixed entry read from an export file; only expenses have a split mode and shares.
 */
final class ImportedFixedEntry {
	/**
	 * @param list<ImportedShare> $shares
	 */
	public function __construct(
		public readonly string $title,
		public readonly int $amountCents,
		public readonly FixedEntryType $type,
		public readonly ?string $payerKey,
		public readonly ?string $categoryKey,
		public readonly ?ExpenseSplitMode $splitMode = null,
		public readonly array $shares = [],
	) {
	}
}
