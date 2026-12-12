<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Exception\InvalidInputException;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\ExpenseInput;
use OCA\HouseholdAccountBook\Service\ExpenseService;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\FixedEntryInput;
use OCA\HouseholdAccountBook\Service\FixedEntryService;
use OCP\IL10N;

/**
 * Adds imported data to a household account book through the regular services, so imported
 * entries pass the same checks as entries made by hand. The caller provides the transaction.
 */
class ImportWriter {
	/** @var array<string, int> */
	private array $memberIds = [];
	/** @var array<string, int> */
	private array $categoryIds = [];

	public function __construct(
		private ImportedMemberMatcher $memberMatcher,
		private ImportedCategoryMatcher $categoryMatcher,
		private FixedEntryService $fixedEntryService,
		private ExpenseService $expenseService,
		private IL10N $l10n,
	) {
	}

	public function write(int $projectId, string $userId, ImportData $data): ImportSummary {
		$summary = new ImportSummary($data->skippedCount);
		$this->memberIds = $this->memberMatcher->match($projectId, $userId, $data->members, $summary);
		$this->categoryIds = $this->categoryMatcher->match($projectId, $userId, $data->categories, $summary);
		foreach ($data->fixedEntries as $entry) {
			$this->importEntry($entry->title, fn () => $this->fixedEntryService->create($projectId, $userId, $this->fixedEntryInput($entry)));
			$summary->countFixedEntry();
		}
		foreach ($data->expenses as $expense) {
			$this->importEntry($expense->title, fn () => $this->expenseService->create($projectId, $userId, $this->expenseInput($expense)));
			$summary->countExpense();
		}
		return $summary;
	}

	private function fixedEntryInput(ImportedFixedEntry $entry): FixedEntryInput {
		return new FixedEntryInput(
			trim($entry->title), $entry->amountCents, $entry->type, $this->optionalMemberId($entry->payerKey), $this->categoryId($entry->categoryKey),
			$entry->splitMode, $this->shareInputs($entry->shares),
		);
	}

	/**
	 * @param list<ImportedShare> $shares
	 * @return list<ExpenseShareInput>
	 */
	private function shareInputs(array $shares): array {
		return array_map(fn (ImportedShare $share) => new ExpenseShareInput($this->memberId($share->memberKey), $share->basisPoints), $shares);
	}

	private function expenseInput(ImportedExpense $expense): ExpenseInput {
		$shares = $this->shareInputs($expense->shares);
		return new ExpenseInput(trim($expense->title), $expense->amountCents, $this->categoryId($expense->categoryKey), $expense->date, $this->memberId($expense->payerKey), $expense->splitMode, $shares);
	}

	/**
	 * Runs the import of one entry and names the entry if it is rejected.
	 */
	private function importEntry(string $title, callable $import): void {
		try {
			$import();
		} catch (InvalidInputException $exception) {
			throw new InvalidTransferException($this->l10n->t('The entry "%1$s" could not be imported: %2$s', [$title, $exception->getMessage()]));
		}
	}

	private function memberId(string $memberKey): int {
		return $this->memberIds[$memberKey] ?? throw new InvalidTransferException($this->l10n->t('The file refers to a member that it does not contain.'));
	}

	private function optionalMemberId(?string $memberKey): ?int {
		return $memberKey === null ? null : $this->memberId($memberKey);
	}

	private function categoryId(?string $categoryKey): ?int {
		if ($categoryKey === null) {
			return null;
		}
		return $this->categoryIds[$categoryKey] ?? throw new InvalidTransferException($this->l10n->t('The file refers to a category that it does not contain.'));
	}
}
