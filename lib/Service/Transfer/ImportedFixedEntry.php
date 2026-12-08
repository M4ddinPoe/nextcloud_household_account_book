<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Db\FixedEntryType;

final class ImportedFixedEntry {
	public function __construct(
		public readonly string $title,
		public readonly int $amountCents,
		public readonly FixedEntryType $type,
		public readonly ?string $memberKey,
		public readonly ?string $categoryKey,
	) {
	}
}
