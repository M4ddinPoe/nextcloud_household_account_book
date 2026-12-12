<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\ProjectMapper;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\IDBConnection;
use OCP\IL10N;

/**
 * Changes title and members of an existing household account book; only the admin may do this.
 */
class ProjectSettingsService {
	public function __construct(
		private ProjectMapper $projectMapper,
		private MemberMapper $memberMapper,
		private FixedEntryMapper $fixedEntryMapper,
		private FixedEntryShareRemoval $fixedEntryShareRemoval,
		private MemberResolver $memberResolver,
		private ExpenseInvolvement $expenseInvolvement,
		private ProjectTitleValidator $titleValidator,
		private ProjectAccess $projectAccess,
		private IDBConnection $db,
		private IL10N $l10n,
	) {
	}

	public function rename(int $projectId, string $userId, string $title): ProjectDetails {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$project = $this->projectMapper->findById($projectId);
		$project->setTitle($this->titleValidator->validate($title));
		$this->projectMapper->update($project);
		return new ProjectDetails($project, $this->memberMapper->findAllForProject($projectId));
	}

	public function addMember(int $projectId, string $userId, MemberInput $memberInput): Member {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$member = $this->memberResolver->resolveNewMember($this->memberMapper->findAllForProject($projectId), $memberInput);
		$member->setProjectId($projectId);
		return $this->memberMapper->insert($member);
	}

	/**
	 * Removes a member; the member's fixed entries remain as entries of the whole household
	 * and the fixed expenses the member shared are borne by the other participants.
	 * Members who paid or share variable expenses cannot be removed.
	 */
	public function removeMember(int $projectId, string $userId, int $memberId): Member {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$member = $this->memberMapper->findInProject($memberId, $projectId);
		if ($member === null) {
			throw new NotFoundException($this->l10n->t('The member does not exist.'));
		}
		if ($member->isAdmin()) {
			throw new InvalidProjectException($this->l10n->t('The admin cannot be removed.'));
		}
		if ($this->expenseInvolvement->isInvolved($projectId, $memberId)) {
			throw new InvalidProjectException($this->l10n->t('The member paid or shares variable expenses and cannot be removed.'));
		}
		$this->db->beginTransaction();
		try {
			$this->fixedEntryMapper->unassignMember($projectId, $memberId);
			$this->fixedEntryShareRemoval->removeMember($projectId, $memberId);
			$this->memberMapper->delete($member);
			$this->db->commit();
			return $member;
		} catch (\Throwable $exception) {
			$this->db->rollBack();
			throw $exception;
		}
	}
}
