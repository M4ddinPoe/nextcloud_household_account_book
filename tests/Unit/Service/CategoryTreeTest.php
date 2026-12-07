<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Service\CategoryTree;
use PHPUnit\Framework\TestCase;

class CategoryTreeTest extends TestCase {
	private CategoryTree $categoryTree;

	protected function setUp(): void {
		$this->categoryTree = new CategoryTree([
			self::category(1, null, 'Leben'),
			self::category(2, 1, 'Wohnung'),
			self::category(3, null, 'Transport'),
			self::category(4, 3, 'Auto'),
			self::category(5, 4, 'Tanken'),
			self::category(6, 4, 'Werkstatt'),
		]);
	}

	public function testSubtreeContainsAllDescendants(): void {
		$this->assertSame([3, 4, 5, 6], $this->categoryTree->subtreeIds(3));
		$this->assertSame([2], $this->categoryTree->subtreeIds(2));
	}

	public function testFindsSiblingsByNameIgnoringCase(): void {
		$this->assertTrue($this->categoryTree->hasSiblingNamed(4, ' tanken '));
		$this->assertFalse($this->categoryTree->hasSiblingNamed(1, 'Tanken'));
		$this->assertTrue($this->categoryTree->hasSiblingNamed(null, 'leben'));
	}

	public function testIgnoresTheCategoryItselfWhenRenaming(): void {
		$this->assertFalse($this->categoryTree->hasSiblingNamed(4, 'Tanken', 5));
	}

	public function testKnowsWhichCategoriesBelongToTheProject(): void {
		$this->assertTrue($this->categoryTree->contains(6));
		$this->assertFalse($this->categoryTree->contains(99));
	}

	private static function category(int $id, ?int $parentId, string $name): Category {
		$category = Category::create(5, $parentId, $name);
		$category->setId($id);
		return $category;
	}
}
