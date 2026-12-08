<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Exception\InvalidTransferException;

/**
 * Typed access to one JSON object of an export file; a missing or wrongly typed value means the file is damaged.
 */
final class ImportRecord {
	/**
	 * @param array<array-key, mixed> $values
	 */
	public function __construct(
		private array $values,
		private string $damagedMessage,
	) {
	}

	public function string(string $key): string {
		$value = $this->values[$key] ?? null;
		return is_string($value) ? $value : throw new InvalidTransferException($this->damagedMessage);
	}

	public function nullableString(string $key): ?string {
		return ($this->values[$key] ?? null) === null ? null : $this->string($key);
	}

	public function int(string $key): int {
		$value = $this->values[$key] ?? null;
		return is_int($value) ? $value : throw new InvalidTransferException($this->damagedMessage);
	}

	public function nullableInt(string $key): ?int {
		return ($this->values[$key] ?? null) === null ? null : $this->int($key);
	}

	/**
	 * @return string|null the id as key, so ids and keys of other formats look alike
	 */
	public function idKey(string $key): ?string {
		return ($this->values[$key] ?? null) === null ? null : (string)$this->int($key);
	}

	/**
	 * @return list<ImportRecord>
	 */
	public function records(string $key): array {
		$value = $this->values[$key] ?? null;
		if (!is_array($value)) {
			throw new InvalidTransferException($this->damagedMessage);
		}
		return array_values(array_map(
			fn (mixed $item) => is_array($item) ? new self($item, $this->damagedMessage) : throw new InvalidTransferException($this->damagedMessage),
			$value,
		));
	}
}
