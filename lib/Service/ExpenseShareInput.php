<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

/**
 * A participant of an expense as requested by the client; basis points only for unequal splits.
 */
final class ExpenseShareInput {
	public function __construct(
		public readonly int $memberId,
		public readonly ?int $basisPoints = null,
	) {
	}
}
