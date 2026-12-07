<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\FixedEntryType;

/**
 * A fixed entry as requested by the client, before validation against the project.
 * Created by FixedEntryInputParser.
 */
final class FixedEntryInput {
	public function __construct(
		public readonly string $title,
		public readonly int $amountCents,
		public readonly FixedEntryType $type,
		public readonly ?int $memberId,
		public readonly ?int $categoryId = null,
	) {
	}
}
