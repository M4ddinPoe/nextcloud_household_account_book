<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCP\IL10N;

/**
 * Converts one bill row of a Cospend CSV export into a variable expense. Members are identified by their name,
 * categories by "category:<Cospend id>". Cospend's reimbursements are imported as expenses without a category,
 * which keeps the balances as they were in Cospend.
 */
class CospendBillConverter {
	public const CATEGORY_KEY_PREFIX = 'category:';
	private const MAXIMUM_TITLE_LENGTH = 255;

	public function __construct(
		private IL10N $l10n,
	) {
	}

	/**
	 * @param array<string, string> $bill values by column name
	 * @param array<string, float> $memberWeights Cospend weight by member name
	 * @param array<string, string> $categoryNames category name by Cospend category id
	 * @return ImportedExpense|null null for deleted bills and bills that cannot be imported
	 */
	public function convert(array $bill, array $memberWeights, array $categoryNames): ?ImportedExpense {
		$amountCents = DecimalAmount::toCents($bill['amount'] ?? '');
		$owers = array_values(array_filter(array_map(trim(...), explode(',', $bill['owers'] ?? '')), fn (string $name) => $name !== ''));
		$payer = trim($bill['payer_name'] ?? '');
		$date = $this->dateOf($bill);
		if (($bill['deleted'] ?? '0') === '1' || $amountCents === null || $amountCents <= 0 || $owers === [] || $payer === '' || $date === null) {
			return null;
		}
		$shares = WeightedShares::fromWeights(array_combine($owers, array_map(fn (string $name) => $memberWeights[$name] ?? 1.0, $owers)));
		$splitMode = WeightedShares::isEqualSplit($shares) ? ExpenseSplitMode::Equal : ExpenseSplitMode::Percentage;
		return new ImportedExpense($this->titleOf($bill), $amountCents, $date, $payer, $this->categoryKeyOf($bill, $categoryNames), $splitMode, $shares);
	}

	/**
	 * @param array<string, string> $bill
	 */
	private function dateOf(array $bill): ?DateTimeImmutable {
		$timestamp = $bill['timestamp'] ?? '';
		$date = ctype_digit($timestamp) ? gmdate(Expense::DATE_FORMAT, (int)$timestamp) : trim($bill['date'] ?? '');
		return DateTimeImmutable::createFromFormat('!' . Expense::DATE_FORMAT, $date) ?: null;
	}

	/**
	 * @param array<string, string> $bill
	 */
	private function titleOf(array $bill): string {
		$title = trim($bill['what'] ?? '');
		return $title === '' ? $this->l10n->t('Imported from Cospend') : mb_substr($title, 0, self::MAXIMUM_TITLE_LENGTH);
	}

	/**
	 * @param array<string, string> $bill
	 * @param array<string, string> $categoryNames
	 */
	private function categoryKeyOf(array $bill, array $categoryNames): ?string {
		$categoryId = trim($bill['categoryid'] ?? '');
		return isset($categoryNames[$categoryId]) ? self::CATEGORY_KEY_PREFIX . $categoryId : null;
	}
}
