<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProjectAccessTest extends TestCase {
	use CreatesTranslatingL10n;

	private MemberMapper&MockObject $memberMapper;
	private ProjectAccess $projectAccess;

	protected function setUp(): void {
		$this->memberMapper = $this->createMock(MemberMapper::class);
		$this->projectAccess = new ProjectAccess($this->memberMapper, $this->createTranslatingL10n());
	}

	public function testRequireMembershipReturnsMembershipOfUser(): void {
		$admin = TestMembers::admin();
		$this->memberMapper->method('findMembership')->with(5, 'alice')->willReturn($admin);

		$this->assertSame($admin, $this->projectAccess->requireMembership(5, 'alice'));
	}

	public function testRequireMembershipRejectsNonMembers(): void {
		$this->memberMapper->method('findMembership')->willReturn(null);
		$this->expectException(NotFoundException::class);

		$this->projectAccess->requireMembership(5, 'mallory');
	}

	public function testAdminMayEditEntriesOfEveryoneAndSharedEntries(): void {
		$this->expectNotToPerformAssertions();

		$this->projectAccess->requireEditPermission(TestMembers::admin(), 2);
		$this->projectAccess->requireEditPermission(TestMembers::admin(), null);
	}

	public function testMemberMayEditOwnEntries(): void {
		$this->expectNotToPerformAssertions();

		$this->projectAccess->requireEditPermission(TestMembers::member(2), 2);
	}

	public function testMemberMayNotEditEntriesOfOthers(): void {
		$this->expectException(AccessDeniedException::class);

		$this->projectAccess->requireEditPermission(TestMembers::member(2), 1);
	}

	public function testMemberMayNotEditSharedEntries(): void {
		$this->expectException(AccessDeniedException::class);

		$this->projectAccess->requireEditPermission(TestMembers::member(2), null);
	}
}
