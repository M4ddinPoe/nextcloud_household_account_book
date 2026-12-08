<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\ProjectOcsController;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberRole;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectDetails;
use OCA\HouseholdAccountBook\Service\ProjectService;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesUserSession;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSNotFoundException;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProjectOcsControllerTest extends TestCase {
	use CreatesUserSession;

	private ProjectService&MockObject $projectService;
	private ProjectSettingsService&MockObject $projectSettingsService;
	private ProjectOcsController $controller;

	protected function setUp(): void {
		$this->projectService = $this->createMock(ProjectService::class);
		$this->projectSettingsService = $this->createMock(ProjectSettingsService::class);
		$this->controller = new ProjectOcsController(
			$this->createMock(IRequest::class),
			$this->projectService,
			$this->projectSettingsService,
			$this->createUserSessionFor('alice'),
		);
	}

	public function testIndexReturnsProjectsWithMembersAsArrays(): void {
		$this->projectService->method('findAllForUser')->with('alice')->willReturn([$this->familyProject()]);

		$response = $this->controller->index();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame([[
			'id' => 7,
			'title' => 'Family',
			'members' => [['id' => 3, 'userId' => 'alice', 'displayName' => 'Alice', 'role' => 'admin']],
		]], $response->getData());
	}

	public function testCreatePassesParsedMembersAndReturnsCreated(): void {
		$this->projectService->expects($this->once())
			->method('create')
			->with('Family', 'alice', [MemberInput::forUser('bob'), MemberInput::forCustomMember('Grandma')])
			->willReturn($this->familyProject());

		$response = $this->controller->create('Family', [
			['type' => 'user', 'userId' => 'bob'],
			['type' => 'custom', 'displayName' => 'Grandma'],
		]);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame('Family', $response->getData()['title']);
	}

	public function testCreateThrowsBadRequestForInvalidProject(): void {
		$this->projectService->method('create')->willThrowException(new InvalidProjectException('Title must be between 1 and 255 characters'));

		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Title must be between 1 and 255 characters');

		$this->controller->create('', []);
	}

	public function testUpdateThrowsNotFoundForUnknownProject(): void {
		$this->projectSettingsService->method('rename')->willThrowException(new NotFoundException('The household account book does not exist.'));

		$this->expectException(OCSNotFoundException::class);

		$this->controller->update(99, 'Family');
	}

	private function familyProject(): ProjectDetails {
		$project = new Project();
		$project->setId(7);
		$project->setTitle('Family');
		$admin = Member::create('alice', 'Alice', MemberRole::Admin);
		$admin->setId(3);
		return new ProjectDetails($project, [$admin]);
	}
}
