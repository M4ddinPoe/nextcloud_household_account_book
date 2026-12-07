<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Db\ExpenseMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\InvalidCategoryException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\CategoryService;
use OCA\HouseholdAccountBook\Service\CategoryValidator;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use OCP\IDBConnection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CategoryServiceTest extends TestCase {
	use CreatesTranslatingL10n;

	private const PROJECT_ID = TestMembers::PROJECT_ID;

	private CategoryMapper&MockObject $categoryMapper;
	private FixedEntryMapper&MockObject $fixedEntryMapper;
	private ExpenseMapper&MockObject $expenseMapper;
	private IDBConnection&MockObject $db;
	private CategoryService $service;

	protected function setUp(): void {
		$this->categoryMapper = $this->createMock(CategoryMapper::class);
		$this->categoryMapper->method('findAllForProject')->willReturn([
			$this->category(1, null, 'Transport'),
			$this->category(2, 1, 'Auto'),
			$this->category(3, 2, 'Tanken'),
		]);
		$this->categoryMapper->method('insert')->willReturnArgument(0);
		$this->categoryMapper->method('update')->willReturnArgument(0);
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findMembership')->willReturnCallback(fn (int $projectId, string $userId) => $userId === 'alice' ? TestMembers::admin() : TestMembers::member());
		$l10n = $this->createTranslatingL10n();
		$this->fixedEntryMapper = $this->createMock(FixedEntryMapper::class);
		$this->expenseMapper = $this->createMock(ExpenseMapper::class);
		$this->db = $this->createMock(IDBConnection::class);
		$this->service = new CategoryService($this->categoryMapper, $this->fixedEntryMapper, $this->expenseMapper, new CategoryValidator($l10n), new ProjectAccess($memberMapper, $l10n), $l10n, $this->db);
	}

	public function testMembersCanReadCategories(): void {
		$this->assertCount(3, $this->service->findAll(self::PROJECT_ID, 'bob'));
	}

	public function testAdminCreatesSubcategory(): void {
		$category = $this->service->create(self::PROJECT_ID, 'alice', 2, ' Werkstatt ');

		$this->assertSame('Werkstatt', $category->getName());
		$this->assertSame(2, $category->getParentId());
	}

	public function testMembersCannotCreateCategories(): void {
		$this->expectException(AccessDeniedException::class);

		$this->service->create(self::PROJECT_ID, 'bob', null, 'Leben');
	}

	public function testRejectsDuplicateNameOnSameLevel(): void {
		$this->expectException(InvalidCategoryException::class);

		$this->service->create(self::PROJECT_ID, 'alice', 2, 'tanken');
	}

	public function testRejectsParentOfOtherProject(): void {
		$this->expectException(InvalidCategoryException::class);

		$this->service->create(self::PROJECT_ID, 'alice', 99, 'Werkstatt');
	}

	public function testRenameKeepsPosition(): void {
		$this->categoryMapper->method('findInProject')->willReturn($this->category(3, 2, 'Tanken'));

		$category = $this->service->rename(self::PROJECT_ID, 'alice', 3, 'Laden');

		$this->assertSame('Laden', $category->getName());
		$this->assertSame(2, $category->getParentId());
	}

	public function testDeleteRemovesWholeBranch(): void {
		$this->categoryMapper->method('findInProject')->willReturn($this->category(1, null, 'Transport'));
		$this->categoryMapper->expects($this->once())->method('deleteByIds')->with(self::PROJECT_ID, [1, 2, 3]);

		$this->assertSame([1, 2, 3], $this->service->delete(self::PROJECT_ID, 'alice', 1));
	}

	public function testDeleteKeepsEntriesWithoutCategoryInOneTransaction(): void {
		$this->categoryMapper->method('findInProject')->willReturn($this->category(2, 1, 'Auto'));
		$this->db->expects($this->once())->method('beginTransaction');
		$this->fixedEntryMapper->expects($this->once())->method('unassignCategories')->with(self::PROJECT_ID, [2, 3]);
		$this->expenseMapper->expects($this->once())->method('unassignCategories')->with(self::PROJECT_ID, [2, 3]);
		$this->db->expects($this->once())->method('commit');

		$this->service->delete(self::PROJECT_ID, 'alice', 2);
	}

	public function testDeleteRollsBackWhenDeletingFails(): void {
		$this->categoryMapper->method('findInProject')->willReturn($this->category(2, 1, 'Auto'));
		$this->categoryMapper->method('deleteByIds')->willThrowException(new \RuntimeException('database gone'));
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');
		$this->expectException(\RuntimeException::class);

		$this->service->delete(self::PROJECT_ID, 'alice', 2);
	}

	public function testDeleteRejectsUnknownCategory(): void {
		$this->categoryMapper->method('findInProject')->willReturn(null);
		$this->expectException(NotFoundException::class);

		$this->service->delete(self::PROJECT_ID, 'alice', 99);
	}

	private function category(int $id, ?int $parentId, string $name): Category {
		$category = Category::create(self::PROJECT_ID, $parentId, $name);
		$category->setId($id);
		return $category;
	}
}
