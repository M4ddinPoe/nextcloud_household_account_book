<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\FixedEntryInput;
use OCA\HouseholdAccountBook\Service\FixedEntryService;
use OCA\HouseholdAccountBook\Service\FixedEntryValidator;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FixedEntryServiceTest extends TestCase {
	use CreatesTranslatingL10n;

	private const PROJECT_ID = TestMembers::PROJECT_ID;

	private FixedEntryMapper&MockObject $fixedEntryMapper;
	private MemberMapper&MockObject $memberMapper;
	private FixedEntryService $fixedEntryService;

	protected function setUp(): void {
		$this->fixedEntryMapper = $this->createMock(FixedEntryMapper::class);
		$this->fixedEntryMapper->method('insert')->willReturnArgument(0);
		$this->fixedEntryMapper->method('update')->willReturnArgument(0);
		$this->memberMapper = $this->createMock(MemberMapper::class);
		$this->memberMapper->method('findMembership')->willReturnCallback(fn (int $projectId, string $userId) => match ($userId) {
			'alice' => TestMembers::admin(),
			'bob' => TestMembers::member(),
			default => null,
		});
		$this->memberMapper->method('findInProject')->willReturnCallback(fn (int $memberId) => $memberId === 1 ? TestMembers::admin() : TestMembers::member());
		$l10n = $this->createTranslatingL10n();
		$projectAccess = new ProjectAccess($this->memberMapper, $l10n);
		$validator = new FixedEntryValidator($this->memberMapper, $this->createMock(CategoryMapper::class), $l10n);
		$this->fixedEntryService = new FixedEntryService($this->fixedEntryMapper, $validator, $projectAccess, $l10n);
	}

	public function testAdminCreatesSharedEntry(): void {
		$entry = $this->fixedEntryService->create(self::PROJECT_ID, 'alice', new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, null));

		$this->assertSame(self::PROJECT_ID, $entry->getProjectId());
		$this->assertSame('monthly_expense', $entry->getType());
		$this->assertNull($entry->getMemberId());
	}

	public function testMemberCreatesOwnEntry(): void {
		$entry = $this->fixedEntryService->create(self::PROJECT_ID, 'bob', new FixedEntryInput('Salary', 250000, FixedEntryType::Income, 2));

		$this->assertSame(2, $entry->getMemberId());
	}

	public function testMemberCannotCreateEntryForOthers(): void {
		$this->fixedEntryMapper->expects($this->never())->method('insert');
		$this->expectException(AccessDeniedException::class);

		$this->fixedEntryService->create(self::PROJECT_ID, 'bob', new FixedEntryInput('Salary', 250000, FixedEntryType::Income, 1));
	}

	public function testNonMemberCannotReadEntries(): void {
		$this->expectException(NotFoundException::class);

		$this->fixedEntryService->findAll(self::PROJECT_ID, 'mallory');
	}

	public function testMemberCannotUpdateEntryOfOthers(): void {
		$this->fixedEntryMapper->method('findInProject')->willReturn($this->createEntry(1));
		$this->expectException(AccessDeniedException::class);

		$this->fixedEntryService->update(self::PROJECT_ID, 10, 'bob', new FixedEntryInput('Salary', 1, FixedEntryType::Income, 2));
	}

	public function testUpdateAppliesInput(): void {
		$this->fixedEntryMapper->method('findInProject')->willReturn($this->createEntry(2));

		$entry = $this->fixedEntryService->update(self::PROJECT_ID, 10, 'bob', new FixedEntryInput('Bonus', 5000, FixedEntryType::YearlyExpense, 2));

		$this->assertSame('Bonus', $entry->getTitle());
		$this->assertSame(5000, $entry->getAmountCents());
		$this->assertSame('yearly_expense', $entry->getType());
	}

	public function testDeleteRejectsUnknownEntry(): void {
		$this->fixedEntryMapper->method('findInProject')->willReturn(null);
		$this->expectException(NotFoundException::class);

		$this->fixedEntryService->delete(self::PROJECT_ID, 10, 'alice');
	}

	private function createEntry(?int $memberId): FixedEntry {
		$entry = new FixedEntry();
		$entry->setId(10);
		$entry->setProjectId(self::PROJECT_ID);
		$entry->setMemberId($memberId);
		return $entry;
	}
}
