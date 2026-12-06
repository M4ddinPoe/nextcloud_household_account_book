<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Exception\InvalidProjectException;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\MemberResolver;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;

class MemberResolverTest extends TestCase {
	use CreatesTranslatingL10n;

	private MemberResolver $memberResolver;

	protected function setUp(): void {
		$userManager = $this->createMock(IUserManager::class);
		$userManager->method('get')->willReturnCallback(fn (string $userId) => $this->createUserIfKnown($userId));
		$this->memberResolver = new MemberResolver($userManager, $this->createTranslatingL10n());
	}

	public function testAdminIsAlwaysFirstMember(): void {
		$members = $this->memberResolver->resolve('alice', []);

		$this->assertSame([['alice', 'Alice', 'admin']], $this->summarize($members));
	}

	public function testResolvesUsersAndCustomMembers(): void {
		$members = $this->memberResolver->resolve('alice', [
			MemberInput::forUser('bob'),
			MemberInput::forCustomMember('  Grandma  '),
		]);

		$this->assertSame([
			['alice', 'Alice', 'admin'],
			['bob', 'Bob', 'member'],
			[null, 'Grandma', 'member'],
		], $this->summarize($members));
	}

	public function testIgnoresDuplicateUsersIncludingTheAdmin(): void {
		$members = $this->memberResolver->resolve('alice', [
			MemberInput::forUser('alice'),
			MemberInput::forUser('bob'),
			MemberInput::forUser('bob'),
		]);

		$this->assertCount(2, $members);
	}

	public function testRejectsDuplicateCustomMemberNamesIgnoringCase(): void {
		$this->expectException(InvalidProjectException::class);
		$this->expectExceptionMessage('There is already a member named grandma.');

		$this->memberResolver->resolve('alice', [MemberInput::forCustomMember('Grandma'), MemberInput::forCustomMember(' grandma ')]);
	}

	public function testRejectsUnknownUser(): void {
		$this->expectException(InvalidProjectException::class);
		$this->expectExceptionMessage('Unknown user: mallory');

		$this->memberResolver->resolve('alice', [MemberInput::forUser('mallory')]);
	}

	public function testRejectsEmptyCustomMemberName(): void {
		$this->expectException(InvalidProjectException::class);

		$this->memberResolver->resolve('alice', [MemberInput::forCustomMember('   ')]);
	}

	private function createUserIfKnown(string $userId): ?IUser {
		$displayNames = ['alice' => 'Alice', 'bob' => 'Bob'];
		if (!isset($displayNames[$userId])) {
			return null;
		}
		$user = $this->createMock(IUser::class);
		$user->method('getDisplayName')->willReturn($displayNames[$userId]);
		return $user;
	}

	/**
	 * @param list<Member> $members
	 * @return list<array{string|null, string, string}>
	 */
	private function summarize(array $members): array {
		return array_map(fn (Member $member) => [$member->getUserId(), $member->getDisplayName(), $member->getRole()], $members);
	}
}
