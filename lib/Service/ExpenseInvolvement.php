<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\ExpenseMapper;
use OCA\HouseholdAccountBook\Db\ExpenseShareMapper;

/**
 * Tells whether a member paid or shares any variable expense. Such members must
 * not be removed, otherwise the balances between the members would change.
 */
class ExpenseInvolvement {
	public function __construct(
		private ExpenseMapper $expenseMapper,
		private ExpenseShareMapper $shareMapper,
	) {
	}

	public function isInvolved(int $projectId, int $memberId): bool {
		return $this->expenseMapper->hasExpensesPaidBy($projectId, $memberId)
			|| $this->shareMapper->hasSharesOf($projectId, $memberId);
	}
}
