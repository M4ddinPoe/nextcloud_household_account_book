<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

/**
 * A member read from an import file; entries refer to it by its key.
 */
final class ImportedMember {
	public function __construct(
		public readonly string $key,
		public readonly ?string $userId,
		public readonly string $displayName,
	) {
	}
}
