<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\Member;

/**
 * Collects the members of a new project and remembers which Nextcloud users
 * and custom member names are already part of it.
 */
final class MemberListBuilder {
	/** @var list<Member> */
	private array $members = [];
	/** @var array<string, true> */
	private array $userIds = [];
	/** @var array<string, true> */
	private array $customNameKeys = [];

	public function add(Member $member): void {
		$this->members[] = $member;
		if ($member->isCustomMember()) {
			$this->customNameKeys[self::customNameKey($member->getDisplayName())] = true;
		} else {
			$this->userIds[(string)$member->getUserId()] = true;
		}
	}

	public function containsUser(string $userId): bool {
		return isset($this->userIds[$userId]);
	}

	public function containsCustomName(string $name): bool {
		return isset($this->customNameKeys[self::customNameKey($name)]);
	}

	/**
	 * @return list<Member>
	 */
	public function getMembers(): array {
		return $this->members;
	}

	private static function customNameKey(string $name): string {
		return mb_strtolower(trim($name));
	}
}
