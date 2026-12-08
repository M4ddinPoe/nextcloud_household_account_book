<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\Transfer\ExportFileParser;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExportFileParserTest extends TestCase {
	use CreatesTranslatingL10n;

	#[DataProvider('provideRejectedFiles')]
	public function testRejectsFilesThatAreNoValidExport(string $content, string $expectedMessage): void {
		$this->expectException(InvalidTransferException::class);
		$this->expectExceptionMessage($expectedMessage);

		(new ExportFileParser($this->createTranslatingL10n()))->parse($content);
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function provideRejectedFiles(): array {
		$valid = ['format' => 'household_account_book', 'version' => 1, 'members' => [], 'categories' => [], 'fixedEntries' => [], 'expenses' => []];
		return [
			'no json' => ['name,weight', 'The file is not an export of a household account book.'],
			'other format' => [json_encode(['format' => 'cospend'] + $valid), 'The file is not an export of a household account book.'],
			'newer version' => [json_encode(['version' => 2] + $valid), 'The export was created by another version of the app and cannot be imported.'],
			'missing list' => [json_encode(array_diff_key($valid, ['expenses' => true])), 'The export file is damaged.'],
			'wrong type' => [json_encode(['fixedEntries' => [['title' => 'Rent', 'amountCents' => '950', 'type' => 'monthly_expense']]] + $valid), 'The export file is damaged.'],
			'unknown entry type' => [json_encode(['fixedEntries' => [['title' => 'Rent', 'amountCents' => 950, 'type' => 'weekly']]] + $valid), 'The export file is damaged.'],
		];
	}
}
