<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\ExpenseInvolvement;
use OCA\HouseholdAccountBook\Service\FixedEntryShareRemoval;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\MemberResolver;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCA\HouseholdAccountBook\Service\ProjectTitleValidator;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use OCP\IDBConnection;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProjectSettingsServiceTest extends TestCase {
	use CreatesTranslatingL10n;

	private const PROJECT_ID = TestMembers::PROJECT_ID;

	private ProjectMapper&MockObject $projectMapper;
	private MemberMapper&MockObject $memberMapper;
	private FixedEntryMapper&MockObject $fixedEntryMapper;
	private FixedEntryShareRemoval&MockObject $fixedEntryShareRemoval;
	private ExpenseInvolvement&MockObject $expenseInvolvement;
	private IDBConnection&MockObject $db;
	private ProjectSettingsService $service;

	protected function setUp(): void {
		$this->projectMapper = $this->createMock(ProjectMapper::class);
		$this->memberMapper = $this->createMock(MemberMapper::class);
		$this->memberMapper->method('findMembership')->willReturnCallback(fn (int $projectId, string $userId) => match ($userId) {
			'alice' => TestMembers::admin(),
			'bob' => TestMembers::member(),
			default => null,
		});
		$this->memberMapper->method('findAllForProject')->willReturn([TestMembers::admin(), TestMembers::member()]);
		$this->memberMapper->method('insert')->willReturnArgument(0);
		$this->fixedEntryMapper = $this->createMock(FixedEntryMapper::class);
		$this->fixedEntryShareRemoval = $this->createMock(FixedEntryShareRemoval::class);
		$this->expenseInvolvement = $this->createMock(ExpenseInvolvement::class);
		$this->db = $this->createMock(IDBConnection::class);
		$l10n = $this->createTranslatingL10n();
		$this->service = new ProjectSettingsService(
			$this->projectMapper, $this->memberMapper, $this->fixedEntryMapper, $this->fixedEntryShareRemoval, new MemberResolver($this->createUserManager(), $l10n),
			$this->expenseInvolvement,
			new ProjectTitleValidator($l10n), new ProjectAccess($this->memberMapper, $l10n), $this->db, $l10n,
		);
	}

	public function testAdminRenamesProject(): void {
		$project = new Project();
		$this->projectMapper->method('findById')->with(self::PROJECT_ID)->willReturn($project);
		$this->projectMapper->expects($this->once())->method('update')->with($project);

		$details = $this->service->rename(self::PROJECT_ID, 'alice', '  Holiday ');

		$this->assertSame('Holiday', $details->project->getTitle());
	}

	public function testMemberCannotRenameProject(): void {
		$this->expectException(AccessDeniedException::class);

		$this->service->rename(self::PROJECT_ID, 'bob', 'Holiday');
	}

	public function testAdminAddsNextcloudUser(): void {
		$member = $this->service->addMember(self::PROJECT_ID, 'alice', MemberInput::forUser('carol'));

		$this->assertSame('carol', $member->getUserId());
		$this->assertSame(self::PROJECT_ID, $member->getProjectId());
		$this->assertSame('member', $member->getRole());
	}

	public function testRejectsUserWhoIsAlreadyMember(): void {
		$this->expectException(InvalidProjectException::class);
		$this->expectExceptionMessage('bob is already a member.');

		$this->service->addMember(self::PROJECT_ID, 'alice', MemberInput::forUser('bob'));
	}

	public function testRemovingMemberTurnsTheirEntriesIntoSharedEntriesAndRemovesTheirShares(): void {
		$this->memberMapper->method('findInProject')->willReturn(TestMembers::member(2));
		$this->fixedEntryMapper->expects($this->once())->method('unassignMember')->with(self::PROJECT_ID, 2);
		$this->fixedEntryShareRemoval->expects($this->once())->method('removeMember')->with(self::PROJECT_ID, 2);
		$this->memberMapper->expects($this->once())->method('delete');
		$this->db->expects($this->once())->method('commit');

		$this->service->removeMember(self::PROJECT_ID, 'alice', 2);
	}

	public function testAdminCannotBeRemoved(): void {
		$this->memberMapper->method('findInProject')->willReturn(TestMembers::admin());
		$this->memberMapper->expects($this->never())->method('delete');
		$this->expectException(InvalidProjectException::class);

		$this->service->removeMember(self::PROJECT_ID, 'alice', 1);
	}

	public function testMemberWithVariableExpensesCannotBeRemoved(): void {
		$this->memberMapper->method('findInProject')->willReturn(TestMembers::member());
		$this->expenseInvolvement->method('isInvolved')->with(self::PROJECT_ID, 2)->willReturn(true);
		$this->memberMapper->expects($this->never())->method('delete');
		$this->expectException(InvalidProjectException::class);

		$this->service->removeMember(self::PROJECT_ID, 'alice', 2);
	}

	public function testRemovingUnknownMemberFails(): void {
		$this->memberMapper->method('findInProject')->willReturn(null);
		$this->expectException(NotFoundException::class);

		$this->service->removeMember(self::PROJECT_ID, 'alice', 99);
	}

	private function createUserManager(): IUserManager {
		$userManager = $this->createMock(IUserManager::class);
		$userManager->method('get')->willReturnCallback(function (string $userId) {
			$user = $this->createMock(IUser::class);
			$user->method('getDisplayName')->willReturn(ucfirst($userId));
			return $user;
		});
		return $userManager;
	}
}
