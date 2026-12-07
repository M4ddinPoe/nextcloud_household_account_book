<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\MemberApiController;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberRole;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MemberApiControllerTest extends TestCase {
	private ProjectSettingsService&MockObject $projectSettingsService;
	private MemberApiController $controller;

	protected function setUp(): void {
		$this->projectSettingsService = $this->createMock(ProjectSettingsService::class);
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);
		$this->controller = new MemberApiController($this->createMock(IRequest::class), $this->projectSettingsService, $userSession);
	}

	public function testCreateAddsCustomMember(): void {
		$member = Member::create(null, 'Grandma', MemberRole::Member);
		$this->projectSettingsService->expects($this->once())
			->method('addMember')
			->with(5, 'alice', MemberInput::forCustomMember('Grandma'))
			->willReturn($member);

		$response = $this->controller->create(5, 'custom', null, 'Grandma');

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($member, $response->getData());
	}

	public function testCreateRejectsMalformedMember(): void {
		$response = $this->controller->create(5, 'group', 'admins', null);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
	}

	public function testDestroyReturnsBadRequestWhenRemovingAdmin(): void {
		$this->projectSettingsService->method('removeMember')->willThrowException(new InvalidProjectException('The admin cannot be removed.'));

		$response = $this->controller->destroy(5, 1);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['message' => 'The admin cannot be removed.'], $response->getData());
	}
}
