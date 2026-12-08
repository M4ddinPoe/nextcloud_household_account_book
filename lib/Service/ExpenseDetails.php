<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use JsonSerializable;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseShare;
use OCA\HouseholdAccountBook\ResponseDefinitions;

/**
 * An expense together with the members who share it.
 *
 * @psalm-import-type HouseholdAccountBookExpense from ResponseDefinitions
 */
final class ExpenseDetails implements JsonSerializable {
	/**
	 * @param list<ExpenseShare> $shares
	 */
	public function __construct(
		public readonly Expense $expense,
		public readonly array $shares,
	) {
	}

	/**
	 * @return HouseholdAccountBookExpense
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'id' => $this->expense->getId(),
			'title' => $this->expense->getTitle(),
			'amountCents' => $this->expense->getAmountCents(),
			'categoryId' => $this->expense->getCategoryId(),
			'date' => $this->expense->formattedDate(),
			'payerMemberId' => $this->expense->getPayerMemberId(),
			'splitMode' => $this->expense->getSplitMode(),
			'shares' => array_map(static fn (ExpenseShare $share): array => $share->jsonSerialize(), $this->shares),
		];
	}
}
