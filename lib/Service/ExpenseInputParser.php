<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Exception\InvalidExpenseException;
use OCP\IL10N;

/**
 * Turns request parameters into an expense input; validation against the project follows in the service.
 */
class ExpenseInputParser {
	public function __construct(
		private IL10N $l10n,
	) {
	}

	/**
	 * @param array<array-key, mixed> $shares
	 */
	public function parse(string $title, int $amountCents, ?int $categoryId, string $date, int $payerMemberId, string $splitMode, array $shares): ExpenseInput {
		$mode = ExpenseSplitMode::tryFrom($splitMode);
		if ($mode === null) {
			throw new InvalidExpenseException($this->l10n->t('Unknown split mode: %s', [$splitMode]));
		}
		return new ExpenseInput(trim($title), $amountCents, $categoryId, $this->parseDate($date), $payerMemberId, $mode, $this->parseShares($shares, $mode));
	}

	private function parseDate(string $date): DateTimeImmutable {
		$parsedDate = DateTimeImmutable::createFromFormat('!' . Expense::DATE_FORMAT, $date);
		if ($parsedDate === false || $parsedDate->format(Expense::DATE_FORMAT) !== $date) {
			throw new InvalidExpenseException($this->l10n->t('Please enter a valid date.'));
		}
		return $parsedDate;
	}

	/**
	 * @param array<array-key, mixed> $shares
	 * @return list<ExpenseShareInput>
	 */
	private function parseShares(array $shares, ExpenseSplitMode $mode): array {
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
