<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use JsonSerializable;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Db\Project;
use OCA\HouseholdAccountBook\ResponseDefinitions;

/**
 * @psalm-import-type HouseholdAccountBookProject from ResponseDefinitions
 */
final class ProjectDetails implements JsonSerializable {
	/**
	 * @param list<Member> $members
	 */
	public function __construct(
		public readonly Project $project,
		public readonly array $members,
	) {
	}

	/**
	 * @return HouseholdAccountBookProject
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'id' => $this->project->getId(),
			'title' => $this->project->getTitle(),
			'members' => array_map(static fn (Member $member): array => $member->jsonSerialize(), $this->members),
		];
	}
}
