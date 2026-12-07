<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\IL10N;

/**
 * Checks who may read and edit the data of a household account book:
 * every member may read, admins may edit everything, other members only
 * entries assigned to themselves.
 */
class ProjectAccess {
	public function __construct(
		private MemberMapper $memberMapper,
		private IL10N $l10n,
	) {
	}

	public function requireMembership(int $projectId, string $userId): Member {
		$membership = $this->memberMapper->findMembership($projectId, $userId);
		if ($membership === null) {
			throw new NotFoundException($this->l10n->t('The household account book does not exist.'));
		}
		return $membership;
	}

	public function requireAdmin(int $projectId, string $userId): Member {
		$membership = $this->requireMembership($projectId, $userId);
		if (!$membership->isAdmin()) {
			throw new AccessDeniedException($this->l10n->t('Only the admin can change the setup.'));
		}
		return $membership;
	}

	public function requireEditPermission(Member $membership, ?int $assignedMemberId): void {
		if (!$membership->isAdmin() && $assignedMemberId !== $membership->getId()) {
			throw new AccessDeniedException($this->l10n->t('You can only edit your own entries.'));
		}
	}
}
