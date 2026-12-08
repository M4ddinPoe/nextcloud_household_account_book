<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Receipt;

use JsonSerializable;

/**
 * Values read from a receipt; every value is null when it could not be read.
 */
final class ReceiptFields implements JsonSerializable {
	public function __construct(
		public readonly ?string $date,
		public readonly ?int $amountCents,
		public readonly ?string $merchant,
	) {
	}

	/**
	 * @return array{date: ?string, amountCents: ?int, merchant: ?string}
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return ['date' => $this->date, 'amountCents' => $this->amountCents, 'merchant' => $this->merchant];
	}
}
