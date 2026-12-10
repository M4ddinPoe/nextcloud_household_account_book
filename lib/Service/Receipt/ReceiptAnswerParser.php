<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Receipt;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Service\Transfer\DecimalAmount;

/**
 * Reads the JSON answer of an image analysis; answers may wrap the JSON in other text or a code block.
 * Some models ignore the requested format and only transcribe the receipt; such answers give no fields.
 */
final class ReceiptAnswerParser {
	private const MAXIMUM_MERCHANT_LENGTH = 255;

	/**
	 * @return ReceiptFields|null the read values, null if the answer has neither a usable date nor a usable total
	 */
	public function parse(string $answer): ?ReceiptFields {
		$values = $this->decodeFirstJsonObject($answer);
		$date = $this->date($values['date'] ?? null);
		$amountCents = $this->amountCents($values['total'] ?? null);
		if ($date === null && $amountCents === null) {
			return null;
		}
		return new ReceiptFields($date, $amountCents, $this->merchant($values['merchant'] ?? null));
	}

	/**
	 * @return array<array-key, mixed>
	 */
	private function decodeFirstJsonObject(string $answer): array {
		$start = strpos($answer, '{');
		$end = strrpos($answer, '}');
		if ($start === false || $end === false || $end < $start) {
			return [];
		}
		$values = json_decode(substr($answer, $start, $end - $start + 1), true);
		return is_array($values) ? $values : [];
	}

	private function date(mixed $value): ?string {
		if (!is_string($value)) {
			return null;
		}
		$date = DateTimeImmutable::createFromFormat('!Y-m-d', trim($value));
		return $date !== false && $date->format('Y-m-d') === trim($value) ? trim($value) : null;
	}

	private function amountCents(mixed $value): ?int {
		if (!is_string($value) && !is_int($value) && !is_float($value)) {
			return null;
		}
		$cents = DecimalAmount::toCents(str_replace(',', '.', (string)$value));
		return $cents !== null && $cents > 0 ? $cents : null;
	}

	private function merchant(mixed $value): ?string {
		$merchant = is_string($value) ? trim($value) : '';
		return $merchant === '' ? null : mb_substr($merchant, 0, self::MAXIMUM_MERCHANT_LENGTH);
	}
}
