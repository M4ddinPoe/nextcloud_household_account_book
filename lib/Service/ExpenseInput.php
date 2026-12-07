<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;

/**
 * An expense as requested by the client, before validation against the project.
 * Created by ExpenseInputParser.
 */
final class ExpenseInput {
	/**
	 * @param list<ExpenseShareInput> $shares
	 */
	public function __construct(
		public readonly string $title,
		public readonly int $amountCents,
		public readonly ?int $categoryId,
		public readonly DateTimeImmutable $date,
		public readonly int $payerMemberId,
		public readonly ExpenseSplitMode $splitMode,
		public readonly array $shares,
	) {
	}
}
