<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use DateTimeImmutable;
use JsonException;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCP\IL10N;

/**
 * Reads a file written by ProjectExporter.
 */
class ExportFileParser {
	public function __construct(
		private IL10N $l10n,
	) {
	}

	public function parse(string $content): ImportData {
		$file = $this->decode($content);
		if (($file['format'] ?? null) !== ProjectExporter::FORMAT) {
			throw new InvalidTransferException($this->l10n->t('The file is not an export of a household account book.'));
		}
		if (($file['version'] ?? null) !== ProjectExporter::VERSION) {
			throw new InvalidTransferException($this->l10n->t('The export was created by another version of the app and cannot be imported.'));
		}
		$record = new ImportRecord($file, $this->l10n->t('The export file is damaged.'));
		return new ImportData(
			array_map(fn (ImportRecord $member) => new ImportedMember((string)$member->int('id'), $member->nullableString('userId'), $member->string('displayName')), $record->records('members')),
			array_map(fn (ImportRecord $category) => new ImportedCategory((string)$category->int('id'), $category->idKey('parentId'), $category->string('name')), $record->records('categories')),
			array_map($this->parseFixedEntry(...), $record->records('fixedEntries')),
			array_map($this->parseExpense(...), $record->records('expenses')),
		);
	}

	/**
	 * @return array<array-key, mixed>
	 */
	private function decode(string $content): array {
		try {
			$file = json_decode($content, true, 64, JSON_THROW_ON_ERROR);
		} catch (JsonException) {
			$file = null;
		}
		return is_array($file) ? $file : throw new InvalidTransferException($this->l10n->t('The file is not an export of a household account book.'));
	}

	private function parseFixedEntry(ImportRecord $entry): ImportedFixedEntry {
		$type = FixedEntryType::tryFrom($entry->string('type')) ?? throw $this->damaged();
		return new ImportedFixedEntry($entry->string('title'), $entry->int('amountCents'), $type, $entry->idKey('memberId'), $entry->idKey('categoryId'));
	}

	private function parseExpense(ImportRecord $expense): ImportedExpense {
		$splitMode = ExpenseSplitMode::tryFrom($expense->string('splitMode')) ?? throw $this->damaged();
		$date = DateTimeImmutable::createFromFormat('!' . Expense::DATE_FORMAT, $expense->string('date')) ?: throw $this->damaged();
		$shares = array_map(
			fn (ImportRecord $share) => new ImportedShare((string)$share->int('memberId'), $share->nullableInt('basisPoints')),
			$expense->records('shares'),
		);
		return new ImportedExpense($expense->string('title'), $expense->int('amountCents'), $date, (string)$expense->int('payerMemberId'), $expense->idKey('categoryId'), $splitMode, $shares);
	}

	private function damaged(): InvalidTransferException {
		return new InvalidTransferException($this->l10n->t('The export file is damaged.'));
	}
}
