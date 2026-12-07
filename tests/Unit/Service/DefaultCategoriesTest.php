<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Db\CategoryMapper;
use OCA\HouseholdAccountBook\Service\DefaultCategories;
use PHPUnit\Framework\TestCase;

class DefaultCategoriesTest extends TestCase {
	public function testCreatesTheDefaultTree(): void {
		$created = [];
		$categoryMapper = $this->createMock(CategoryMapper::class);
		$categoryMapper->method('insert')->willReturnCallback(function (Category $category) use (&$created) {
			$category->setId(count($created) + 1);
			$created[] = [$category->getId(), $category->getParentId(), $category->getName(), $category->getProjectId()];
			return $category;
		});

		(new DefaultCategories($categoryMapper))->createFor(5);

		$this->assertSame([
			[1, null, 'Leben', 5],
			[2, 1, 'Wohnung', 5],
			[3, 1, 'Versicherung', 5],
			[4, null, 'Transport', 5],
			[5, 4, 'Auto', 5],
			[6, 5, 'Tanken', 5],
			[7, 5, 'Werkstatt', 5],
		], $created);
	}
}
