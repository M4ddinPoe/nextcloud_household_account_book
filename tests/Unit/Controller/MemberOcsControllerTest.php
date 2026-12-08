<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\MemberOcsController;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberRole;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesUserSession;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MemberOcsControllerTest extends TestCase {
	use CreatesUserSession;

	private ProjectSettingsService&MockObject $projectSettingsService;
	private MemberOcsController $controller;

	protected function setUp(): void {
		$this->projectSettingsService = $this->createMock(ProjectSettingsService::class);
		$this->controller = new MemberOcsController($this->createMock(IRequest::class), $this->projectSettingsService, $this->createUserSessionFor('alice'));
	}

	public function testCreateAddsCustomMemberAndReturnsCreated(): void {
		$member = Member::create(null, 'Grandma', MemberRole::Member);
		$member->setId(4);
		$this->projectSettingsService->expects($this->once())
			->method('addMember')
			->with(5, 'alice', MemberInput::forCustomMember('Grandma'))
			->willReturn($member);

		$response = $this->controller->create(5, 'custom', null, 'Grandma');

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame(['id' => 4, 'userId' => null, 'displayName' => 'Grandma', 'role' => 'member'], $response->getData());
	}

	public function testDestroyThrowsForbiddenForNonAdmin(): void {
		$this->projectSettingsService->method('removeMember')->willThrowException(new AccessDeniedException('Only the admin can change the setup.'));

		$this->expectException(OCSForbiddenException::class);
		$this->expectExceptionMessage('Only the admin can change the setup.');

		$this->controller->destroy(5, 4);
	}
}
