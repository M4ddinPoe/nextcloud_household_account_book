<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\CategoryApiController;
use OCA\HouseholdAccountBook\Db\Category;
use OCA\HouseholdAccountBook\Exception\InvalidCategoryException;
use OCA\HouseholdAccountBook\Service\CategoryService;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CategoryApiControllerTest extends TestCase {
	private CategoryService&MockObject $categoryService;
	private CategoryApiController $controller;

	protected function setUp(): void {
		$this->categoryService = $this->createMock(CategoryService::class);
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);
		$this->controller = new CategoryApiController($this->createMock(IRequest::class), $this->categoryService, $userSession);
	}

	public function testCreatePassesParentAndName(): void {
		$category = Category::create(5, 2, 'Werkstatt');
		$this->categoryService->expects($this->once())->method('create')->with(5, 'alice', 2, 'Werkstatt')->willReturn($category);

		$response = $this->controller->create(5, 'Werkstatt', 2);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($category, $response->getData());
	}

	public function testCreateReturnsBadRequestForInvalidName(): void {
		$this->categoryService->method('create')->willThrowException(new InvalidCategoryException('Category names must be between 1 and 255 characters long.'));

		$response = $this->controller->create(5, '', null);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
	}

	public function testMovePassesTheDirection(): void {
		$categories = [Category::create(5, null, 'Leben')];
		$this->categoryService->expects($this->once())->method('move')->with(5, 'alice', 1, 'up')->willReturn($categories);

		$response = $this->controller->move(5, 1, 'up');

		$this->assertSame($categories, $response->getData());
	}

	public function testDestroyReturnsAllDeletedIds(): void {
		$this->categoryService->method('delete')->with(5, 'alice', 1)->willReturn([1, 2, 3]);

		$response = $this->controller->destroy(5, 1);

		$this->assertSame(['deletedIds' => [1, 2, 3]], $response->getData());
	}
}
