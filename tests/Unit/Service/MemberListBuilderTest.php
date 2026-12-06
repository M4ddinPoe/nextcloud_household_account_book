<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberRole;
use OCA\HouseholdAccountBook\Service\MemberListBuilder;
use PHPUnit\Framework\TestCase;

class MemberListBuilderTest extends TestCase {
	public function testKeepsMembersInOrderOfAdding(): void {
		$admin = Member::create('alice', 'Alice', MemberRole::Admin);
		$grandma = Member::create(null, 'Grandma', MemberRole::Member);
		$memberList = new MemberListBuilder();

		$memberList->add($admin);
		$memberList->add($grandma);

		$this->assertSame([$admin, $grandma], $memberList->getMembers());
	}

	public function testRemembersNextcloudUsers(): void {
		$memberList = new MemberListBuilder();

		$memberList->add(Member::create('alice', 'Alice', MemberRole::Admin));

		$this->assertTrue($memberList->containsUser('alice'));
		$this->assertFalse($memberList->containsUser('bob'));
		$this->assertFalse($memberList->containsCustomName('Alice'));
	}

	public function testComparesCustomNamesIgnoringCaseAndSurroundingSpaces(): void {
		$memberList = new MemberListBuilder();

		$memberList->add(Member::create(null, 'Grandma', MemberRole::Member));

		$this->assertTrue($memberList->containsCustomName('  grandma '));
		$this->assertFalse($memberList->containsCustomName('Grandpa'));
	}
}
