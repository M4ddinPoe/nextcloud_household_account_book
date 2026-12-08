<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\CategoryService;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedCategory;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedCategoryMatcher;
use OCA\HouseholdAccountBook\Service\Transfer\ImportSummary;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use PHPUnit\Framework\TestCase;

class ImportedCategoryMatcherTest extends TestCase {
	use CreatesTranslatingL10n;

	private ImportedCategoryMatcher $matcher;
	/** @var list<array{int|null, string}> */
	private array $created = [];

	protected function setUp(): void {
		$categoryMapper = $this->createMock(CategoryMapper::class);
		$categoryMapper->method('findAllForProject')->willReturn([$this->category(1, null, 'Life'), $this->category(2, 1, 'Rent'), $this->category(3, null, 'Rent')]);
		$categoryService = $this->createMock(CategoryService::class);
		$categoryService->method('create')->willReturnCallback(function (int $projectId, string $userId, ?int $parentId, string $name) {
			$this->created[] = [$parentId, $name];
			return $this->category(100 + count($this->created), $parentId, $name);
		});
		$this->matcher = new ImportedCategoryMatcher($categoryMapper, $categoryService, $this->createTranslatingL10n());
	}

	public function testMatchesCategoriesOnTheSameLevelAndCreatesMissingOnesParentsFirst(): void {
		$summary = new ImportSummary();

		$categoryIds = $this->matcher->match(TestMembers::PROJECT_ID, 'alice', [
			new ImportedCategory('c', 'b', 'Electricity'),
			new ImportedCategory('a', null, 'life'),
			new ImportedCategory('r', 'a', 'Rent'),
			new ImportedCategory('b', 'a', 'Energy'),
		], $summary);

		$this->assertEquals(['a' => 1, 'b' => 101, 'c' => 102, 'r' => 2], $categoryIds);
		$this->assertSame([[1, 'Energy'], [101, 'Electricity']], $this->created);
		$this->assertSame(['Energy', 'Electricity'], $summary->jsonSerialize()['createdCategories']);
	}

	public function testRejectsCategoriesThatAreTheirOwnParent(): void {
		$this->expectException(InvalidTransferException::class);

		$this->matcher->match(TestMembers::PROJECT_ID, 'alice', [new ImportedCategory('a', 'b', 'A'), new ImportedCategory('b', 'a', 'B')], new ImportSummary());
	}

	private function category(int $id, ?int $parentId, string $name): Category {
		$category = Category::create(TestMembers::PROJECT_ID, $parentId, $name);
		$category->setId($id);
		return $category;
	}
}
