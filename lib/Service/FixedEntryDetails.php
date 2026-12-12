<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use JsonSerializable;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryShare;
use OCA\HouseholdAccountBook\ResponseDefinitions;

/**
 * A fixed entry together with the members who share it; income has no shares.
 *
 * @psalm-import-type HouseholdAccountBookFixedEntry from ResponseDefinitions
 */
final class FixedEntryDetails implements JsonSerializable {
	/**
	 * @param list<FixedEntryShare> $shares
	 */
	public function __construct(
		public readonly FixedEntry $entry,
		public readonly array $shares,
	) {
	}

	/**
	 * @return HouseholdAccountBookFixedEntry
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'id' => $this->entry->getId(),
			'payerMemberId' => $this->entry->getMemberId(),
			'type' => $this->entry->getType(),
			'title' => $this->entry->getTitle(),
			'amountCents' => $this->entry->getAmountCents(),
			'categoryId' => $this->entry->getCategoryId(),
			'splitMode' => $this->entry->getSplitMode(),
			'shares' => array_map(static fn (FixedEntryShare $share): array => $share->jsonSerialize(), $this->shares),
		];
	}
}
