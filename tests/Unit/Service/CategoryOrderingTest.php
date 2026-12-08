<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Service\CategoryMoveDirection;
use OCA\HouseholdAccountBook\Service\CategoryOrdering;
use PHPUnit\Framework\TestCase;

class CategoryOrderingTest extends TestCase {
	private CategoryOrdering $ordering;

	protected function setUp(): void {
		$this->ordering = new CategoryOrdering();
	}

	public function testNextPositionFollowsTheLastSibling(): void {
		$categories = [$this->category(1, null, 'Leben', 0), $this->category(2, null, 'Transport', 4), $this->category(3, 1, 'Wohnung', 7)];

		$this->assertSame(5, $this->ordering->nextPosition($categories, null));
		$this->assertSame(8, $this->ordering->nextPosition($categories, 1));
		$this->assertSame(0, $this->ordering->nextPosition($categories, 3));
	}

	public function testMoveUpSwapsWithThePreviousSibling(): void {
		$categories = [$this->category(1, null, 'Leben', 0), $this->category(2, null, 'Transport', 1), $this->category(3, null, 'Sport', 2)];

		$changed = $this->ordering->move($categories, 3, CategoryMoveDirection::Up);

		$this->assertEquals(['Transport' => 2, 'Sport' => 1], $this->sortOrdersOf($changed));
	}

	public function testMoveDownIgnoresOtherLevels(): void {
		$categories = [$this->category(1, null, 'Leben', 0), $this->category(2, 1, 'Wohnung', 0), $this->category(3, null, 'Transport', 1)];

		$changed = $this->ordering->move($categories, 1, CategoryMoveDirection::Down);

		$this->assertEquals(['Leben' => 1, 'Transport' => 0], $this->sortOrdersOf($changed));
	}

	public function testMoveAtTheEdgeChangesNothing(): void {
		$categories = [$this->category(1, null, 'Leben', 0), $this->category(2, null, 'Transport', 1)];

		$this->assertSame([], $this->ordering->move($categories, 1, CategoryMoveDirection::Up));
		$this->assertSame([], $this->ordering->move($categories, 2, CategoryMoveDirection::Down));
	}

	public function testMoveRenumbersSiblingsWithoutGapsOrTies(): void {
		$categories = [$this->category(1, null, 'Leben', 0), $this->category(2, null, 'Transport', 0), $this->category(3, null, 'Sport', 5)];

		$this->ordering->move($categories, 2, CategoryMoveDirection::Up);

		$this->assertEquals(['Transport' => 0, 'Leben' => 1, 'Sport' => 2], $this->sortOrdersOf($categories));
	}

	public function testSortAlphabeticallyOrdersEveryLevelOfEveryProjectByName(): void {
		$categories = [
			$this->category(1, null, 'Transport', 0),
			$this->category(2, null, 'Ärzte', 0),
			$this->category(3, null, 'Leben', 0),
			$this->category(4, 3, 'Wohnung', 0),
			$this->category(5, 3, 'Versicherungen', 0),
			$this->category(6, null, 'Zoo', 0, 9),
		];

		$this->ordering->sortAlphabetically($categories);

		$this->assertEquals(
			['Transport' => 2, 'Ärzte' => 0, 'Leben' => 1, 'Wohnung' => 1, 'Versicherungen' => 0, 'Zoo' => 0],
			$this->sortOrdersOf($categories),
		);
	}

	/**
	 * @param list<Category> $categories
	 * @return array<string, int>
	 */
	private function sortOrdersOf(array $categories): array {
		$sortOrders = [];
		foreach ($categories as $category) {
			$sortOrders[$category->getName()] = $category->getSortOrder();
		}
		return $sortOrders;
	}

	private function category(int $id, ?int $parentId, string $name, int $sortOrder, int $projectId = 5): Category {
		$category = Category::create($projectId, $parentId, $name, $sortOrder);
		$category->setId($id);
		return $category;
	}
}
