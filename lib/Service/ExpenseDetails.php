<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use JsonSerializable;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseShare;

/**
 * An expense together with the members who share it.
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
	 * @return array{id: int, title: string, amountCents: int, categoryId: int|null, date: string, payerMemberId: int, splitMode: string, shares: list<ExpenseShare>}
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
			'shares' => $this->shares,
		];
	}
}
