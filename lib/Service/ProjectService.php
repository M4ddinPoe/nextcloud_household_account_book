<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IDBConnection;
use OCP\IL10N;

class ProjectService {
	private const MAXIMUM_TITLE_LENGTH = 255;

	public function __construct(
		private ProjectMapper $projectMapper,
		private MemberMapper $memberMapper,
		private MemberResolver $memberResolver,
		private IDBConnection $db,
		private ITimeFactory $timeFactory,
		private IL10N $l10n,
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
			$this->db->commit();
			return new ProjectDetails($savedProject, $members);
		} catch (\Throwable $exception) {
			$this->db->rollBack();
			throw $exception;
		}
	}

	private function createProjectEntity(string $title, string $adminUserId): Project {
		$trimmedTitle = trim($title);
		if ($trimmedTitle === '' || mb_strlen($trimmedTitle) > self::MAXIMUM_TITLE_LENGTH) {
			throw new InvalidProjectException($this->l10n->t('The title must be between 1 and 255 characters long.'));
		}
		$project = new Project();
		$project->setTitle($trimmedTitle);
		$project->setCreatedBy($adminUserId);
		$project->setCreatedAt($this->timeFactory->getTime());
		return $project;
	}
}
