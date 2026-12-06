<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Support;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberRole;

final class TestMembers {
	public const PROJECT_ID = 5;

	public static function admin(int $id = 1): Member {
		return self::create($id, 'alice', MemberRole::Admin);
	}

	public static function member(int $id = 2): Member {
		return self::create($id, 'bob', MemberRole::Member);
	}

	private static function create(int $id, string $userId, MemberRole $role): Member {
		$member = Member::create($userId, ucfirst($userId), $role);
		$member->setId($id);
		$member->setProjectId(self::PROJECT_ID);
		return $member;
	}
}
