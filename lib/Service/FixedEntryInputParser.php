<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;
use OCP\IL10N;

/**
 * Turns request parameters into a fixed entry input; validation against the project follows in the service.
 * Split mode and shares of an income are ignored, because income is not shared.
 */
class FixedEntryInputParser {
	public function __construct(
		private ShareInputParser $shareParser,
		private IL10N $l10n,
	) {
	}

	/**
	 * @param array<array-key, mixed> $shares
	 */
	public function parse(string $title, int $amountCents, string $type, ?int $payerMemberId, ?int $categoryId = null, ?string $splitMode = null, array $shares = []): FixedEntryInput {
		$entryType = FixedEntryType::tryFrom($type);
		if ($entryType === null) {
			throw new InvalidFixedEntryException($this->l10n->t('Unknown entry type: %s', [$type]));
		}
		if (!$entryType->isExpense()) {
			return new FixedEntryInput(trim($title), $amountCents, $entryType, $payerMemberId, $categoryId);
		}
		$mode = ExpenseSplitMode::tryFrom($splitMode ?? '');
		if ($mode === null) {
			throw new InvalidFixedEntryException($this->l10n->t('Unknown split mode: %s', [$splitMode ?? '']));
		}
		return new FixedEntryInput(trim($title), $amountCents, $entryType, $payerMemberId, $categoryId, $mode, $this->shareParser->parse($shares, $mode));
	}
}
