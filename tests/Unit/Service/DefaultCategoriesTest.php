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
			[3, 1, 'Versicherungen', 5],
			[4, null, 'Transport', 5],
			[5, 4, 'Auto', 5],
			[6, 5, 'Tanken', 5],
			[7, 5, 'Werkstatt', 5],
			[8, 5, 'Versicherung', 5],
			[9, 4, 'Bus & Bahn', 5],
			[10, null, 'Allgemein', 5],
			[11, null, 'Lernen / Weiterbildung', 5],
			[12, null, 'Party', 5],
			[13, 12, 'Geschenke', 5],
			[14, null, 'Restaurant', 5],
			[15, 14, 'Lieferdienst', 5],
			[16, null, 'Sport', 5],
			[17, 16, 'Ausrüstung', 5],
			[18, 16, 'Abos / Eintritte', 5],
			[19, null, 'Unterhaltung', 5],
			[20, 19, 'Streaming', 5],
			[21, 19, 'Musik', 5],
			[22, 19, 'Zeitungen/Magazine', 5],
			[23, null, 'Sonstiges', 5],
		], $created);
	}
}
