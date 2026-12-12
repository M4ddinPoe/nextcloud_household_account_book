<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\InvalidFixedEntryException;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\ExpenseShareValidator;
use OCA\HouseholdAccountBook\Service\FixedEntryInput;
use OCA\HouseholdAccountBook\Service\FixedEntryValidator;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FixedEntryValidatorTest extends TestCase {
	use CreatesTranslatingL10n;

	private FixedEntryValidator $validator;

	protected function setUp(): void {
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findInProject')->willReturnCallback(fn (int $memberId) => $memberId === 1 ? TestMembers::admin() : null);
		$categoryMapper = $this->createMock(CategoryMapper::class);
		$categoryMapper->method('findInProject')->willReturnCallback(fn (int $categoryId) => $categoryId === 3 ? Category::create(5, null, 'Life') : null);
		$l10n = $this->createTranslatingL10n();
		$this->validator = new FixedEntryValidator($memberMapper, $categoryMapper, new ExpenseShareValidator($memberMapper, $l10n), $l10n);
	}

	public function testAcceptsEntryOfMember(): void {
		$this->expectNotToPerformAssertions();

		$this->validator->validate(5, new FixedEntryInput('Salary', 300000, FixedEntryType::Income, 1));
	}

	public function testAcceptsCategoryOfTheProject(): void {
		$this->expectNotToPerformAssertions();

		$this->validator->validate(5, new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, 1, 3, ExpenseSplitMode::Equal, [new ExpenseShareInput(1)]));
	}

	public function testRejectsCategoryOfAnotherProject(): void {
		$this->expectException(InvalidFixedEntryException::class);
		$this->expectExceptionMessage('The category does not exist.');

		$this->validator->validate(5, new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, 1, 99, ExpenseSplitMode::Equal, [new ExpenseShareInput(1)]));
	}

	public function testAcceptsExactlyOneMillionEuros(): void {
		$this->expectNotToPerformAssertions();

		$this->validator->validate(5, new FixedEntryInput('Bonus', 1_000_000_00, FixedEntryType::Income, null));
	}

	public function testAcceptsIncomeOfTheWholeHousehold(): void {
		$this->expectNotToPerformAssertions();

		$this->validator->validate(5, new FixedEntryInput('Child benefit', 25000, FixedEntryType::Income, null));
	}

	public function testRejectsExpenseWithoutSplitMode(): void {
		$this->expectException(InvalidFixedEntryException::class);
		$this->expectExceptionMessage('Unknown split mode: ');

		$this->validator->validate(5, new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, 1));
	}

	public function testRejectsExpenseWithoutParticipants(): void {
		$this->expectExceptionMessage('Please choose at least one member who shares the expense.');

		$this->validator->validate(5, new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, 1, null, ExpenseSplitMode::Equal, []));
	}

	public function testRejectsPercentagesNotAddingUpToHundred(): void {
		$this->expectExceptionMessage('The percentages must add up to 100 percent.');

		$this->validator->validate(5, new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, 1, null, ExpenseSplitMode::Percentage, [new ExpenseShareInput(1, 9000)]));
	}

	/**
	 * @return array<string, array{FixedEntryInput, string}>
	 */
	public static function provideInvalidInputs(): array {
		return [
			'empty title' => [new FixedEntryInput('', 100, FixedEntryType::Income, null), 'title'],
			'zero amount' => [new FixedEntryInput('Rent', 0, FixedEntryType::Income, null), 'amount'],
			'negative amount' => [new FixedEntryInput('Rent', -5, FixedEntryType::Income, null), 'greater than zero'],
			'more than one million euros' => [new FixedEntryInput('Rent', 1_000_000_01, FixedEntryType::Income, null), 'must not exceed'],
			'member of other project' => [new FixedEntryInput('Rent', 100, FixedEntryType::Income, 99), 'member'],
		];
	}

	#[DataProvider('provideInvalidInputs')]
	public function testRejectsInvalidInput(FixedEntryInput $input, string $expectedMessagePart): void {
		$this->expectException(InvalidFixedEntryException::class);
		$this->expectExceptionMessageMatches("/$expectedMessagePart/");

		$this->validator->validate(5, $input);
	}
}
