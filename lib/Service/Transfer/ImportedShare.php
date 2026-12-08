<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

/**
 * A participant of an imported expense; basis points only for unequal splits.
 */
final class ImportedShare {
	public function __construct(
		public readonly string $memberKey,
		public readonly ?int $basisPoints = null,
	) {
	}
}
