<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\ProjectApiController;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectDetails;
use OCA\HouseholdAccountBook\Service\ProjectService;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProjectApiControllerTest extends TestCase {
	private ProjectService&MockObject $projectService;
	private ProjectSettingsService&MockObject $projectSettingsService;
	private ProjectApiController $controller;

	protected function setUp(): void {
		$this->projectService = $this->createMock(ProjectService::class);
		$this->projectSettingsService = $this->createMock(ProjectSettingsService::class);
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);
		$this->controller = new ProjectApiController($this->createMock(IRequest::class), $this->projectService, $this->projectSettingsService, $userSession);
	}

	public function testIndexReturnsProjectsOfCurrentUser(): void {
		$this->projectService->method('findAllForUser')->with('alice')->willReturn([]);

		$response = $this->controller->index();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame([], $response->getData());
	}

	public function testCreatePassesParsedMembersToService(): void {
		$details = new ProjectDetails(new Project(), []);
		$this->projectService->expects($this->once())
			->method('create')
			->with('Family', 'alice', [MemberInput::forUser('bob'), MemberInput::forCustomMember('Grandma')])
			->willReturn($details);

		$response = $this->controller->create('Family', [
			['type' => 'user', 'userId' => 'bob'],
			['type' => 'custom', 'displayName' => 'Grandma'],
		]);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($details, $response->getData());
	}

	public function testCreateReturnsBadRequestForInvalidProject(): void {
		$this->projectService->method('create')->willThrowException(new InvalidProjectException('Title must be between 1 and 255 characters'));

		$response = $this->controller->create('', []);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['message' => 'Title must be between 1 and 255 characters'], $response->getData());
	}

	public function testUpdateRenamesProjectOfCurrentUser(): void {
		$details = new ProjectDetails(new Project(), []);
		$this->projectSettingsService->expects($this->once())->method('rename')->with(5, 'alice', 'Holiday')->willReturn($details);

		$response = $this->controller->update(5, 'Holiday');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame($details, $response->getData());
	}

	public function testUpdateReturnsForbiddenForNonAdmins(): void {
		$this->projectSettingsService->method('rename')->willThrowException(new AccessDeniedException('Only the admin can change the setup.'));

		$response = $this->controller->update(5, 'Holiday');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
	}
}
