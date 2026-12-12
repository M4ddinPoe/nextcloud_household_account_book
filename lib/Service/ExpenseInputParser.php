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
		private ShareInputParser $shareParser,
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
		return new ExpenseInput(trim($title), $amountCents, $categoryId, $this->parseDate($date), $payerMemberId, $mode, $this->shareParser->parse($shares, $mode));
	}

	private function parseDate(string $date): DateTimeImmutable {
		$parsedDate = DateTimeImmutable::createFromFormat('!' . Expense::DATE_FORMAT, $date);
		if ($parsedDate === false || $parsedDate->format(Expense::DATE_FORMAT) !== $date) {
			throw new InvalidExpenseException($this->l10n->t('Please enter a valid date.'));
		}
		return $parsedDate;
	}
}
