<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberRole;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCP\IL10N;
use OCP\IUserManager;

/**
 * Turns requested members into member entities. The creating user always
 * becomes the first member and admin. Duplicate Nextcloud users are ignored,
 * duplicate custom member names are rejected.
 */
class MemberResolver {
	private const MAXIMUM_NAME_LENGTH = 255;

	public function __construct(
		private IUserManager $userManager,
		private IL10N $l10n,
	) {
	}

	/**
	 * @param list<MemberInput> $memberInputs
	 * @return list<Member>
	 */
	public function resolve(string $adminUserId, array $memberInputs): array {
		$memberList = new MemberListBuilder();
		$memberList->add($this->createUserMember($adminUserId, MemberRole::Admin));
		foreach ($memberInputs as $memberInput) {
			if ($memberInput->isCustomMember()) {
				$memberList->add($this->createCustomMember($memberList, (string)$memberInput->customName));
			} elseif (!$memberList->containsUser((string)$memberInput->userId)) {
				$memberList->add($this->createUserMember((string)$memberInput->userId, MemberRole::Member));
			}
		}
		return $memberList->getMembers();
	}

	private function createUserMember(string $userId, MemberRole $role): Member {
		$user = $this->userManager->get($userId);
		if ($user === null) {
			throw new InvalidProjectException($this->l10n->t('Unknown user: %s', [$userId]));
		}
		return Member::create($userId, $user->getDisplayName(), $role);
	}

	/**
	 * Resolves a member to add to an existing project. Unlike when creating a project,
	 * a Nextcloud user who is already a member is rejected instead of ignored.
	 *
	 * @param list<Member> $existingMembers
	 */
	public function resolveNewMember(array $existingMembers, MemberInput $memberInput): Member {
		$memberList = new MemberListBuilder();
		array_map($memberList->add(...), $existingMembers);
		if ($memberInput->isCustomMember()) {
			return $this->createCustomMember($memberList, (string)$memberInput->customName);
		}
		$userId = (string)$memberInput->userId;
		if ($memberList->containsUser($userId)) {
			throw new InvalidProjectException($this->l10n->t('%s is already a member.', [$userId]));
		}
		return $this->createUserMember($userId, MemberRole::Member);
	}

	private function createCustomMember(MemberListBuilder $memberList, string $name): Member {
		$trimmedName = trim($name);
		if ($trimmedName === '' || mb_strlen($trimmedName) > self::MAXIMUM_NAME_LENGTH) {
			throw new InvalidProjectException($this->l10n->t('Member names must be between 1 and 255 characters long.'));
		}
		if ($memberList->containsCustomName($trimmedName)) {
			throw new InvalidProjectException($this->l10n->t('There is already a member named %s.', [$trimmedName]));
		}
		return Member::create(null, $trimmedName, MemberRole::Member);
	}
}
