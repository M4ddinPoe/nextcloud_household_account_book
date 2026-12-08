<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Db\MemberRole;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedMember;
use OCA\HouseholdAccountBook\Service\Transfer\ImportedMemberMatcher;
use OCA\HouseholdAccountBook\Service\Transfer\ImportSummary;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use PHPUnit\Framework\TestCase;

class ImportedMemberMatcherTest extends TestCase {
	public function testMatchesNextcloudUsersAndNamesAndAddsEverybodyElseWithoutAccount(): void {
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findAllForProject')->willReturn([TestMembers::admin(), TestMembers::member()]);
		$settings = $this->createMock(ProjectSettingsService::class);
		$settings->expects($this->once())->method('addMember')
			->with(TestMembers::PROJECT_ID, 'alice', MemberInput::forCustomMember('Carol'))
			->willReturnCallback(function () {
				$member = Member::create(null, 'Carol', MemberRole::Member);
				$member->setId(9);
				return $member;
			});
		$summary = new ImportSummary();

		$memberIds = (new ImportedMemberMatcher($memberMapper, $settings))->match(TestMembers::PROJECT_ID, 'alice', [
			new ImportedMember('10', 'alice', 'Alice Old Name'),
			new ImportedMember('11', null, ' BOB '),
			new ImportedMember('12', 'carol', 'Carol'),
			new ImportedMember('13', null, 'carol'),
		], $summary);

		$this->assertSame(['10' => 1, '11' => 2, '12' => 9, '13' => 9], $memberIds);
		$this->assertSame(['Carol'], $summary->jsonSerialize()['createdMembers']);
	}
}
