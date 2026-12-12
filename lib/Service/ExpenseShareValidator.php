<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\InvalidExpenseException;
use OCP\IL10N;

/**
 * Checks who shares a variable or fixed expense: at least one distinct member of the project and,
 * for an unequal split, positive parts that add up to exactly 100 %.
 */
class ExpenseShareValidator {
	private const FULL_BASIS_POINTS = 10_000;

	public function __construct(
		private MemberMapper $memberMapper,
		private IL10N $l10n,
	) {
	}

	/**
	 * @param list<ExpenseShareInput> $shares
	 */
	public function validate(int $projectId, ExpenseSplitMode $splitMode, array $shares): void {
		$this->validateParticipants($projectId, $shares);
		if ($splitMode === ExpenseSplitMode::Percentage) {
			$this->validatePercentages($shares);
		}
	}

	/**
	 * @param list<ExpenseShareInput> $shares
	 */
	private function validateParticipants(int $projectId, array $shares): void {
		$memberIds = array_map(fn (ExpenseShareInput $share) => $share->memberId, $shares);
		if ($memberIds === []) {
			throw new InvalidExpenseException($this->l10n->t('Please choose at least one member who shares the expense.'));
		}
		if (count(array_unique($memberIds)) !== count($memberIds)) {
			throw new InvalidExpenseException($this->l10n->t('Every member can share an expense only once.'));
		}
		foreach ($memberIds as $memberId) {
			if ($this->memberMapper->findInProject($memberId, $projectId) === null) {
				throw new InvalidExpenseException($this->l10n->t('The member does not belong to this household account book.'));
			}
		}
	}

	/**
	 * @param list<ExpenseShareInput> $shares
	 */
	private function validatePercentages(array $shares): void {
		$total = 0;
		foreach ($shares as $share) {
			if ($share->basisPoints === null || $share->basisPoints <= 0) {
				throw new InvalidExpenseException($this->l10n->t('Every participant needs a percentage greater than zero.'));
			}
			$total += $share->basisPoints;
		}
		if ($total !== self::FULL_BASIS_POINTS) {
			throw new InvalidExpenseException($this->l10n->t('The percentages must add up to 100 percent.'));
		}
	}
}
