<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Controller\PageController;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

class PageControllerTest extends TestCase {
	private PageController $controller;

	protected function setUp(): void {
		$this->controller = new PageController($this->createMock(IRequest::class));
	}

	public function testIndexRendersMainTemplateOfThisApp(): void {
		$response = $this->controller->index();

		$this->assertSame(Application::APP_ID, $response->getApp());
		$this->assertSame(PageController::MAIN_TEMPLATE, $response->getTemplateName());
	}
}
