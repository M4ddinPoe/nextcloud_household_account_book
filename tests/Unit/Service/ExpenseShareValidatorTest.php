<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\InvalidExpenseException;
use OCA\HouseholdAccountBook\Service\ExpenseInput;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\ExpenseShareValidator;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use PHPUnit\Framework\TestCase;

class ExpenseShareValidatorTest extends TestCase {
	use CreatesTranslatingL10n;

	private ExpenseShareValidator $validator;

	protected function setUp(): void {
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findInProject')->willReturnCallback(fn (int $memberId) => match ($memberId) {
			1 => TestMembers::admin(),
			2 => TestMembers::member(),
			default => null,
		});
		$this->validator = new ExpenseShareValidator($memberMapper, $this->createTranslatingL10n());
	}

	public function testAcceptsEqualSplit(): void {
		$this->expectNotToPerformAssertions();

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input(ExpenseSplitMode::Equal, [new ExpenseShareInput(1), new ExpenseShareInput(2)]));
	}

	public function testAcceptsPercentagesAddingUpToHundred(): void {
		$this->expectNotToPerformAssertions();

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input(ExpenseSplitMode::Percentage, [new ExpenseShareInput(1, 6667), new ExpenseShareInput(2, 3333)]));
	}

	public function testRejectsExpenseWithoutParticipants(): void {
		$this->expectExceptionMessage('Please choose at least one member who shares the expense.');

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input(ExpenseSplitMode::Equal, []));
	}

	public function testRejectsDuplicateParticipants(): void {
		$this->expectExceptionMessage('Every member can share an expense only once.');

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input(ExpenseSplitMode::Equal, [new ExpenseShareInput(1), new ExpenseShareInput(1)]));
	}

	public function testRejectsParticipantFromOtherProject(): void {
		$this->expectExceptionMessage('The member does not belong to this household account book.');

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input(ExpenseSplitMode::Equal, [new ExpenseShareInput(1), new ExpenseShareInput(9)]));
	}

	public function testRejectsPercentagesNotAddingUpToHundred(): void {
		$this->expectExceptionMessage('The percentages must add up to 100 percent.');

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input(ExpenseSplitMode::Percentage, [new ExpenseShareInput(1, 5000), new ExpenseShareInput(2, 4000)]));
	}

	public function testRejectsMissingOrZeroPercentage(): void {
		$this->expectException(InvalidExpenseException::class);
		$this->expectExceptionMessage('Every participant needs a percentage greater than zero.');

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input(ExpenseSplitMode::Percentage, [new ExpenseShareInput(1, 10000), new ExpenseShareInput(2, 0)]));
	}

	/**
	 * @param list<ExpenseShareInput> $shares
	 */
	private function input(ExpenseSplitMode $mode, array $shares): ExpenseInput {
		return new ExpenseInput('Pizza', 3000, null, new DateTimeImmutable('2026-12-07'), 1, $mode, $shares);
	}
}
