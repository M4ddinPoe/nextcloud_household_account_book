<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCP\IL10N;

/**
 * Reads the bills of a Cospend project exported as CSV as variable expenses.
 * Only members and categories used by the imported bills are taken over.
 */
class CospendCsvParser {
	private const BILL_COLUMNS = ['what', 'amount', 'payer_name', 'owers'];
	private const MEMBER_COLUMNS = ['name', 'weight'];
	private const CATEGORY_COLUMNS = ['categoryname', 'categoryid'];

	public function __construct(
		private CospendBillConverter $billConverter,
		private IL10N $l10n,
	) {
	}

	public function parse(string $content): ImportData {
		$sections = CsvSections::read($content);
		$bills = self::sectionWith($sections, self::BILL_COLUMNS)
			?? throw new InvalidTransferException($this->l10n->t('The file is not a Cospend CSV export.'));
		$categoryNames = self::categoryNames(self::sectionWith($sections, self::CATEGORY_COLUMNS) ?? []);
		$memberWeights = self::memberWeights(self::sectionWith($sections, self::MEMBER_COLUMNS) ?? []);
		$expenses = array_values(array_filter(array_map(
			fn (array $bill) => $this->billConverter->convert($bill, $memberWeights, $categoryNames),
			$bills,
		)));
		return new ImportData(self::membersOf($expenses), self::categoriesOf($expenses, $categoryNames), [], $expenses, count($bills) - count($expenses));
	}

	/**
	 * @param list<list<array<string, string>>> $sections
	 * @param list<string> $columns
	 * @return list<array<string, string>>|null rows of the first section that has all columns
	 */
	private static function sectionWith(array $sections, array $columns): ?array {
		foreach ($sections as $rows) {
			if ($rows !== [] && array_diff($columns, array_keys($rows[0])) === []) {
				return $rows;
			}
		}
		return null;
	}

	/**
	 * @param list<array<string, string>> $rows
	 * @return array<string, string>
	 */
	private static function categoryNames(array $rows): array {
		$names = [];
		foreach ($rows as $row) {
			$names[trim($row['categoryid'])] = trim($row['categoryname']);
		}
		return array_filter($names, fn (string $name) => $name !== '');
	}

	/**
	 * @param list<array<string, string>> $rows
	 * @return array<string, float>
	 */
	private static function memberWeights(array $rows): array {
		$weights = [];
		foreach ($rows as $row) {
			$weights[trim($row['name'])] = is_numeric($row['weight']) ? (float)$row['weight'] : 1.0;
		}
		return $weights;
	}

	/**
	 * @param list<ImportedExpense> $expenses
	 * @return list<ImportedMember>
	 */
	private static function membersOf(array $expenses): array {
		$names = [];
		foreach ($expenses as $expense) {
			$names[$expense->payerKey] = true;
			foreach ($expense->shares as $share) {
				$names[$share->memberKey] = true;
			}
		}
		return array_map(fn (string|int $name) => new ImportedMember((string)$name, null, (string)$name), array_keys($names));
	}

	/**
	 * @param list<ImportedExpense> $expenses
	 * @param array<string, string> $categoryNames
	 * @return list<ImportedCategory>
	 */
	private static function categoriesOf(array $expenses, array $categoryNames): array {
		$keys = array_unique(array_filter(array_map(fn (ImportedExpense $expense) => $expense->categoryKey, $expenses)));
		return array_values(array_map(
			fn (string $key) => new ImportedCategory($key, null, $categoryNames[substr($key, strlen(CospendBillConverter::CATEGORY_KEY_PREFIX))]),
			$keys,
		));
	}
}
