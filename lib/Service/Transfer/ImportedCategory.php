<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

/**
 * A category read from an import file; entries and subcategories refer to it by its key.
 */
final class ImportedCategory {
	public function __construct(
		public readonly string $key,
		public readonly ?string $parentKey,
		public readonly string $name,
	) {
	}
}
