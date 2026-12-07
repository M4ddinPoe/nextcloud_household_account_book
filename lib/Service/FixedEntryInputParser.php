<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;
use OCP\IL10N;

/**
 * Turns request parameters into a fixed entry input; validation against the project follows in the service.
 */
class FixedEntryInputParser {
	public function __construct(
		private IL10N $l10n,
	) {
	}

	public function parse(string $title, int $amountCents, string $type, ?int $memberId, ?int $categoryId = null): FixedEntryInput {
		$entryType = FixedEntryType::tryFrom($type);
		if ($entryType === null) {
			throw new InvalidFixedEntryException($this->l10n->t('Unknown entry type: %s', [$type]));
		}
		return new FixedEntryInput(trim($title), $amountCents, $entryType, $memberId, $categoryId);
	}
}
