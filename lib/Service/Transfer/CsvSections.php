<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

/**
 * Splits a CSV file into sections that are separated by empty lines and start with a header row,
 * as Cospend writes them (members, bills, categories, …).
 */
final class CsvSections {
	/**
	 * @return list<list<array<string, string>>> per section its rows as values by column name
	 */
	public static function read(string $content): array {
		$sections = [];
		$header = null;
		foreach (self::csvRows($content) as $row) {
			if (self::isEmpty($row)) {
				$header = null;
			} elseif ($header === null) {
				$header = array_map(fn (?string $column) => trim((string)$column, " \u{FEFF}"), $row);
				$sections[] = [];
			} else {
				$sections[count($sections) - 1][] = self::combine($header, $row);
			}
		}
		return array_values($sections);
	}

	/**
	 * @return \Generator<int, list<string|null>>
	 */
	private static function csvRows(string $content): \Generator {
		$stream = fopen('php://memory', 'r+');
		if ($stream === false) {
			return;
		}
		fwrite($stream, $content);
		rewind($stream);
		while (is_array($row = fgetcsv($stream, null, ',', '"', ''))) {
			yield $row;
		}
		fclose($stream);
	}

	/**
	 * @param list<string|null> $row
	 */
	private static function isEmpty(array $row): bool {
		return array_filter($row, fn (?string $value) => $value !== null && trim($value) !== '') === [];
	}

	/**
	 * @param list<string> $header
	 * @param list<string|null> $row
	 * @return array<string, string>
	 */
	private static function combine(array $header, array $row): array {
		$values = [];
		foreach ($header as $index => $column) {
			$values[$column] = (string)($row[$index] ?? '');
		}
		return $values;
	}
}
