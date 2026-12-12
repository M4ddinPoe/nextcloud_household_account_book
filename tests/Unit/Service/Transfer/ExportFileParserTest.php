<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\Transfer\ExportFileParser;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedFixedEntry;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedShare;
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
			'newer version' => [json_encode(['version' => 3] + $valid), 'The export was created by another version of the app and cannot be imported.'],
			'missing list' => [json_encode(array_diff_key($valid, ['expenses' => true])), 'The export file is damaged.'],
			'wrong type' => [json_encode(['fixedEntries' => [['title' => 'Rent', 'amountCents' => '950', 'type' => 'monthly_expense']]] + $valid), 'The export file is damaged.'],
			'expense without split mode' => [json_encode(['version' => 2, 'fixedEntries' => [['title' => 'Rent', 'amountCents' => 950, 'type' => 'monthly_expense', 'payerMemberId' => null, 'categoryId' => null, 'shares' => []]]] + $valid), 'The export file is damaged.'],
			'unknown entry type' => [json_encode(['fixedEntries' => [['title' => 'Rent', 'amountCents' => 950, 'type' => 'weekly']]] + $valid), 'The export file is damaged.'],
		];
	}

	public function testReadsFixedEntriesOfTheFirstVersionAsSharedByTheirMemberOrAllMembers(): void {
		$file = [
			'format' => 'household_account_book',
			'version' => 1,
			'members' => [['id' => 1, 'userId' => 'alice', 'displayName' => 'Alice'], ['id' => 2, 'userId' => null, 'displayName' => 'Bob']],
			'categories' => [],
			'fixedEntries' => [
				['title' => 'Rent', 'amountCents' => 95000, 'type' => 'monthly_expense', 'memberId' => null, 'categoryId' => null],
				['title' => 'Gym', 'amountCents' => 3000, 'type' => 'monthly_expense', 'memberId' => 2, 'categoryId' => null],
				['title' => 'Salary', 'amountCents' => 300000, 'type' => 'income', 'memberId' => 1, 'categoryId' => null],
			],
			'expenses' => [],
		];

		$data = (new ExportFileParser($this->createTranslatingL10n()))->parse(json_encode($file));

		$this->assertEquals([
			new ImportedFixedEntry('Rent', 95000, FixedEntryType::MonthlyExpense, null, null, ExpenseSplitMode::Equal, [new ImportedShare('1'), new ImportedShare('2')]),
			new ImportedFixedEntry('Gym', 3000, FixedEntryType::MonthlyExpense, '2', null, ExpenseSplitMode::Equal, [new ImportedShare('2')]),
			new ImportedFixedEntry('Salary', 300000, FixedEntryType::Income, '1', null),
		], $data->fixedEntries);
	}
}
