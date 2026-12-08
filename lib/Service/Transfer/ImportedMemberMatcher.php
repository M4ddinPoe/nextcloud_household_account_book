<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Service\MemberInput;
use OCA\HouseholdAccountBook\Service\ProjectSettingsService;

/**
 * Finds the members of the household account book for imported members: the same Nextcloud user or,
 * failing that, the same name. Anybody else is added as a member without a Nextcloud account, so an
 * import never gives a Nextcloud user access to the household account book.
 */
class ImportedMemberMatcher {
	public function __construct(
		private MemberMapper $memberMapper,
		private ProjectSettingsService $projectSettingsService,
	) {
	}

	/**
	 * @param list<ImportedMember> $importedMembers
	 * @return array<string, int> member id by imported key
	 */
	public function match(int $projectId, string $userId, array $importedMembers, ImportSummary $summary): array {
		$members = $this->memberMapper->findAllForProject($projectId);
		$memberIds = [];
		foreach ($importedMembers as $importedMember) {
			$member = $this->findMatching($members, $importedMember);
			if ($member === null) {
				$member = $this->projectSettingsService->addMember($projectId, $userId, MemberInput::forCustomMember($importedMember->displayName));
				$members[] = $member;
				$summary->addCreatedMember($member->getDisplayName());
			}
			$memberIds[$importedMember->key] = $member->getId();
		}
		return $memberIds;
	}

	/**
	 * @param list<Member> $members
	 */
	private function findMatching(array $members, ImportedMember $importedMember): ?Member {
		foreach ($members as $member) {
			if ($importedMember->userId !== null && $member->getUserId() === $importedMember->userId) {
				return $member;
			}
		}
		$name = self::nameKey($importedMember->displayName);
		foreach ($members as $member) {
			if (self::nameKey($member->getDisplayName()) === $name) {
				return $member;
			}
		}
		return null;
	}

	private static function nameKey(string $name): string {
		return mb_strtolower(trim($name));
	}
}
