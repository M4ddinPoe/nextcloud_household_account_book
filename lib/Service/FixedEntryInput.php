<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntryType;

/**
 * A fixed entry as requested by the client, before validation against the project.
 * Created by FixedEntryInputParser. Only expenses have a split mode and shares.
 */
final class FixedEntryInput {
	/**
	 * @param list<ExpenseShareInput> $shares
	 */
	public function __construct(
		public readonly string $title,
		public readonly int $amountCents,
		public readonly FixedEntryType $type,
		public readonly ?int $payerMemberId,
		public readonly ?int $categoryId = null,
		public readonly ?ExpenseSplitMode $splitMode = null,
		public readonly array $shares = [],
	) {
	}
}
