<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\MemberRole;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Service\DefaultCategories;
use OCA\HouseholdAccountBook\Service\MemberResolver;
use OCA\HouseholdAccountBook\Service\ProjectService;
use OCA\HouseholdAccountBook\Service\ProjectTitleValidator;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IDBConnection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ProjectServiceTest extends TestCase {
	use CreatesTranslatingL10n;

	private ProjectMapper&MockObject $projectMapper;
	private MemberMapper&MockObject $memberMapper;
	private MemberResolver&MockObject $memberResolver;
	private IDBConnection&MockObject $db;
	private DefaultCategories&MockObject $defaultCategories;
	private ProjectService $projectService;

	protected function setUp(): void {
		$this->projectMapper = $this->createMock(ProjectMapper::class);
		$this->memberMapper = $this->createMock(MemberMapper::class);
		$this->memberResolver = $this->createMock(MemberResolver::class);
		$this->db = $this->createMock(IDBConnection::class);
		$this->defaultCategories = $this->createMock(DefaultCategories::class);
		$timeFactory = $this->createMock(ITimeFactory::class);
		$timeFactory->method('getTime')->willReturn(1765000000);
		$this->projectService = new ProjectService($this->projectMapper, $this->memberMapper, $this->memberResolver, $this->db, $timeFactory, new ProjectTitleValidator($this->createTranslatingL10n()), $this->defaultCategories);
	}

	public function testCreateSavesProjectAndMembersInTransaction(): void {
		$admin = Member::create('alice', 'Alice', MemberRole::Admin);
		$this->memberResolver->method('resolve')->willReturn([$admin]);
		$this->projectMapper->method('insert')->willReturnCallback(fn (Project $project) => $this->withId($project, 7));
		$this->memberMapper->expects($this->once())->method('insert')->with($admin);
		$this->defaultCategories->expects($this->once())->method('createFor')->with($this->callback(fn (Project $project) => $project->getId() === 7));
		$this->db->expects($this->once())->method('commit');

		$details = $this->projectService->create('  Family  ', 'alice', []);

		$this->assertSame('Family', $details->project->getTitle());
		$this->assertSame('alice', $details->project->getCreatedBy());
		$this->assertSame(7, $admin->getProjectId());
	}

	public function testCreateRejectsEmptyTitle(): void {
		$this->projectMapper->expects($this->never())->method('insert');
		$this->expectException(InvalidProjectException::class);

		$this->projectService->create('   ', 'alice', []);
	}

	public function testCreateRollsBackWhenSavingFails(): void {
		$this->memberResolver->method('resolve')->willReturn([Member::create('alice', 'Alice', MemberRole::Admin)]);
		$this->projectMapper->method('insert')->willThrowException(new RuntimeException('database down'));
		$this->db->expects($this->once())->method('rollBack');
		$this->expectException(RuntimeException::class);

		$this->projectService->create('Family', 'alice', []);
	}

	public function testFindAllForUserLoadsMembersOfEachProject(): void {
		$project = $this->withId(new Project(), 3);
		$this->projectMapper->method('findAllForUser')->with('alice')->willReturn([$project]);
		$this->memberMapper->method('findAllForProject')->with(3)->willReturn([Member::create('alice', 'Alice', MemberRole::Admin)]);

		$projects = $this->projectService->findAllForUser('alice');

		$this->assertCount(1, $projects);
		$this->assertCount(1, $projects[0]->members);
	}

	private function withId(Project $project, int $id): Project {
		$project->setId($id);
		return $project;
	}
}
