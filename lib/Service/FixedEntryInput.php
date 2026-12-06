<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;

/**
 * A fixed entry as requested by the client, before validation against the project.
 */
final class FixedEntryInput {
	public function __construct(
		public readonly string $title,
		public readonly int $amountCents,
		public readonly FixedEntryType $type,
		public readonly ?int $memberId,
	) {
	}

	public static function fromRequest(string $title, int $amountCents, string $type, ?int $memberId): self {
		$entryType = FixedEntryType::tryFrom($type);
		if ($entryType === null) {
			throw new InvalidFixedEntryException("Unknown entry type: $type");
		}
		return new self(trim($title), $amountCents, $entryType, $memberId);
	}
}
