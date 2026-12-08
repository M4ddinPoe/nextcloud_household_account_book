<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use JsonSerializable;

/**
 * What an import added to the household account book, shown to the admin afterwards.
 */
final class ImportSummary implements JsonSerializable {
	/** @var list<string> */
	private array $createdMembers = [];
	/** @var list<string> */
	private array $createdCategories = [];
	private int $fixedEntryCount = 0;
	private int $expenseCount = 0;

	public function __construct(
		private int $skippedCount = 0,
	) {
	}

	public function addCreatedMember(string $name): void {
		$this->createdMembers[] = $name;
	}

	public function addCreatedCategory(string $name): void {
		$this->createdCategories[] = $name;
	}

	public function countFixedEntry(): void {
		$this->fixedEntryCount++;
	}

	public function countExpense(): void {
		$this->expenseCount++;
	}

	/**
	 * @return array{createdMembers: list<string>, createdCategories: list<string>, fixedEntries: int, expenses: int, skipped: int}
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'createdMembers' => $this->createdMembers,
			'createdCategories' => $this->createdCategories,
			'fixedEntries' => $this->fixedEntryCount,
			'expenses' => $this->expenseCount,
			'skipped' => $this->skippedCount,
		];
	}
}
