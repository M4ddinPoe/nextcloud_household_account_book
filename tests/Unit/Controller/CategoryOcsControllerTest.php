<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\CategoryOcsController;
use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Exception\InvalidCategoryException;
use OCA\HouseholdAccountBook\Service\CategoryService;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesUserSession;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CategoryOcsControllerTest extends TestCase {
	use CreatesUserSession;

	private CategoryService&MockObject $categoryService;
	private CategoryOcsController $controller;

	protected function setUp(): void {
		$this->categoryService = $this->createMock(CategoryService::class);
		$this->controller = new CategoryOcsController($this->createMock(IRequest::class), $this->categoryService, $this->createUserSessionFor('alice'));
	}

	public function testIndexReturnsCategoriesAsArrays(): void {
		$category = Category::create(5, 2, 'Werkstatt');
		$category->setId(9);
		$this->categoryService->method('findAll')->with(5, 'alice')->willReturn([$category]);

		$response = $this->controller->index(5);

		$this->assertSame([['id' => 9, 'parentId' => 2, 'name' => 'Werkstatt', 'sortOrder' => 0]], $response->getData());
	}

	public function testCreatePassesParentAndNameAndReturnsCreated(): void {
		$category = Category::create(5, 2, 'Werkstatt');
		$this->categoryService->expects($this->once())->method('create')->with(5, 'alice', 2, 'Werkstatt')->willReturn($category);

		$response = $this->controller->create(5, 'Werkstatt', 2);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame('Werkstatt', $response->getData()['name']);
	}

	public function testCreateThrowsBadRequestForInvalidName(): void {
		$this->categoryService->method('create')->willThrowException(new InvalidCategoryException('Category names must be between 1 and 255 characters long.'));

		$this->expectException(OCSBadRequestException::class);

		$this->controller->create(5, '', null);
	}

	public function testMoveReturnsAllCategoriesInTheirNewOrder(): void {
		$category = Category::create(5, null, 'Leben', 1);
		$category->setId(4);
		$this->categoryService->expects($this->once())->method('move')->with(5, 'alice', 4, 'down')->willReturn([$category]);

		$response = $this->controller->move(5, 4, 'down');

		$this->assertSame([['id' => 4, 'parentId' => null, 'name' => 'Leben', 'sortOrder' => 1]], $response->getData());
	}

	public function testMoveThrowsBadRequestForUnknownDirection(): void {
		$this->categoryService->method('move')->willThrowException(new InvalidCategoryException('Unknown direction: left'));

		$this->expectException(OCSBadRequestException::class);

		$this->controller->move(5, 4, 'left');
	}

	public function testDestroyReturnsAllDeletedIds(): void {
		$this->categoryService->method('delete')->with(5, 'alice', 1)->willReturn([1, 2, 3]);

		$response = $this->controller->destroy(5, 1);

		$this->assertSame(['deletedIds' => [1, 2, 3]], $response->getData());
	}
}
