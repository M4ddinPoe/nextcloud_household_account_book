<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberRole;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCP\IUserManager;

/**
 * Turns requested members into member entities. The creating user always
 * becomes the first member and admin; duplicate Nextcloud users are ignored.
 */
class MemberResolver {
	private const MAXIMUM_NAME_LENGTH = 255;

	public function __construct(
		private IUserManager $userManager,
	) {
	}

	/**
	 * @param list<MemberInput> $memberInputs
	 * @return list<Member>
	 */
	public function resolve(string $adminUserId, array $memberInputs): array {
		$members = [$this->createUserMember($adminUserId, MemberRole::Admin)];
		$addedUserIds = [$adminUserId];
		foreach ($memberInputs as $memberInput) {
			if ($memberInput->isCustomMember()) {
				$members[] = $this->createCustomMember((string)$memberInput->customName);
				continue;
			}
			$userId = (string)$memberInput->userId;
			if (!in_array($userId, $addedUserIds, true)) {
				$members[] = $this->createUserMember($userId, MemberRole::Member);
				$addedUserIds[] = $userId;
			}
		}
		return $members;
	}

	private function createUserMember(string $userId, MemberRole $role): Member {
		$user = $this->userManager->get($userId);
		if ($user === null) {
			throw new InvalidProjectException("Unknown user: $userId");
		}
		return Member::create($userId, $user->getDisplayName(), $role);
	}

	private function createCustomMember(string $name): Member {
		$trimmedName = trim($name);
		if ($trimmedName === '' || mb_strlen($trimmedName) > self::MAXIMUM_NAME_LENGTH) {
			throw new InvalidProjectException('Member name must be between 1 and 255 characters');
		}
		return Member::create(null, $trimmedName, MemberRole::Member);
	}
}
