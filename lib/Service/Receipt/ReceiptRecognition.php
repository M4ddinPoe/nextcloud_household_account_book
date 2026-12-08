<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Receipt;

use JsonSerializable;

/**
 * State of a receipt recognition: still pending, failed, or done with either read values or the raw text.
 */
final class ReceiptRecognition implements JsonSerializable {
	public const STATUS_PENDING = 'pending';
	public const STATUS_DONE = 'done';
	public const STATUS_FAILED = 'failed';

	private function __construct(
		public readonly string $status,
		public readonly ?ReceiptFields $fields = null,
		public readonly ?string $text = null,
	) {
	}

	public static function pending(): self {
		return new self(self::STATUS_PENDING);
	}

	public static function failed(): self {
		return new self(self::STATUS_FAILED);
	}

	public static function withFields(ReceiptFields $fields): self {
		return new self(self::STATUS_DONE, $fields);
	}

	public static function withText(string $text): self {
		return new self(self::STATUS_DONE, null, $text);
	}

	public function isFinished(): bool {
		return $this->status !== self::STATUS_PENDING;
	}

	/**
	 * @return array{status: string, fields?: ReceiptFields, text?: string}
	 */
	#[\Override]
	public function jsonSerialize(): array {
		$json = ['status' => $this->status];
		if ($this->fields !== null) {
			$json['fields'] = $this->fields;
		}
		if ($this->text !== null) {
			$json['text'] = $this->text;
		}
		return $json;
	}
}
