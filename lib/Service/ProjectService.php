<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IDBConnection;

class ProjectService {
	public function __construct(
		private ProjectMapper $projectMapper,
		private MemberMapper $memberMapper,
		private MemberResolver $memberResolver,
		private IDBConnection $db,
		private ITimeFactory $timeFactory,
		private ProjectTitleValidator $titleValidator,
		private DefaultCategories $defaultCategories,
	) {
	}

	/**
	 * @return list<ProjectDetails>
	 */
	public function findAllForUser(string $userId): array {
		return array_map(
			fn (Project $project) => new ProjectDetails($project, $this->memberMapper->findAllForProject($project->getId())),
			$this->projectMapper->findAllForUser($userId),
		);
	}

	/**
	 * @param list<MemberInput> $memberInputs
	 */
	public function create(string $title, string $adminUserId, array $memberInputs): ProjectDetails {
		$project = $this->createProjectEntity($title, $adminUserId);
		$members = $this->memberResolver->resolve($adminUserId, $memberInputs);
		return $this->saveInTransaction($project, $members);
	}

	/**
	 * @param list<Member> $members
	 */
	private function saveInTransaction(Project $project, array $members): ProjectDetails {
		$this->db->beginTransaction();
		try {
			$savedProject = $this->projectMapper->insert($project);
			foreach ($members as $member) {
				$member->setProjectId($savedProject->getId());
				$this->memberMapper->insert($member);
			}
			$this->defaultCategories->createFor($savedProject->getId());
			$this->db->commit();
			return new ProjectDetails($savedProject, $members);
		} catch (\Throwable $exception) {
			$this->db->rollBack();
			throw $exception;
		}
	}

	private function createProjectEntity(string $title, string $adminUserId): Project {
		$project = new Project();
		$project->setTitle($this->titleValidator->validate($title));
		$project->setCreatedBy($adminUserId);
		$project->setCreatedAt($this->timeFactory->getTime());
		return $project;
	}
}
