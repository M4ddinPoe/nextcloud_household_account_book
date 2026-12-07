<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Service\ExpenseInput;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\ExpenseShareValidator;
use OCA\HouseholdAccountBook\Service\ExpenseValidator;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExpenseValidatorTest extends TestCase {
	use CreatesTranslatingL10n;

	private ExpenseValidator $validator;

	protected function setUp(): void {
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findInProject')->willReturnCallback(fn (int $memberId) => $memberId === 1 ? TestMembers::admin() : null);
		$categoryMapper = $this->createMock(CategoryMapper::class);
		$categoryMapper->method('findInProject')->willReturn(null);
		$l10n = $this->createTranslatingL10n();
		$this->validator = new ExpenseValidator($memberMapper, $categoryMapper, new ExpenseShareValidator($memberMapper, $l10n), $l10n);
	}

	public function testAcceptsValidExpense(): void {
		$this->expectNotToPerformAssertions();

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input());
	}

	#[DataProvider('provideInvalidInputs')]
	public function testRejectsInvalidInput(string $title, int $amountCents, int $payerMemberId, ?int $categoryId, string $message): void {
		$this->expectExceptionMessage($message);

		$this->validator->validate(TestMembers::PROJECT_ID, $this->input($title, $amountCents, $payerMemberId, $categoryId));
	}

	/**
	 * @return iterable<string, array{string, int, int, int|null, string}>
	 */
	public static function provideInvalidInputs(): iterable {
		yield 'empty title' => ['', 3000, 1, null, 'The title must be between 1 and 255 characters long.'];
		yield 'zero amount' => ['Pizza', 0, 1, null, 'The amount must be greater than zero.'];
		yield 'huge amount' => ['Pizza', 1_000_000_01, 1, null, 'The amount must not exceed 1,000,000 €.'];
		yield 'unknown payer' => ['Pizza', 3000, 9, null, 'The member does not belong to this household account book.'];
		yield 'unknown category' => ['Pizza', 3000, 1, 4, 'The category does not exist.'];
	}

	private function input(string $title = 'Pizza', int $amountCents = 3000, int $payerMemberId = 1, ?int $categoryId = null): ExpenseInput {
		return new ExpenseInput($title, $amountCents, $categoryId, new DateTimeImmutable('2026-12-07'), $payerMemberId, ExpenseSplitMode::Equal, [new ExpenseShareInput(1)]);
	}
}
