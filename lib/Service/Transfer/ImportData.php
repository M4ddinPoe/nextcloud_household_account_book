<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

/**
 * Everything read from an import file, independent of its format.
 */
final class ImportData {
	/**
	 * @param list<ImportedMember> $members
	 * @param list<ImportedCategory> $categories
	 * @param list<ImportedFixedEntry> $fixedEntries
	 * @param list<ImportedExpense> $expenses
	 * @param int $skippedCount rows of the file that cannot be imported, e.g. deleted bills
	 */
	public function __construct(
		public readonly array $members,
		public readonly array $categories,
		public readonly array $fixedEntries,
		public readonly array $expenses,
		public readonly int $skippedCount = 0,
	) {
	}
}
