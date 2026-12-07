<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\IL10N;

class FixedEntryService {
	public function __construct(
		private FixedEntryMapper $fixedEntryMapper,
		private FixedEntryValidator $validator,
		private ProjectAccess $projectAccess,
		private IL10N $l10n,
	) {
	}

	/**
	 * @return list<FixedEntry>
	 */
	public function findAll(int $projectId, string $userId): array {
		$this->projectAccess->requireMembership($projectId, $userId);
		return $this->fixedEntryMapper->findAllForProject($projectId);
	}

	public function create(int $projectId, string $userId, FixedEntryInput $input): FixedEntry {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		$this->projectAccess->requireEditPermission($membership, $input->memberId);
		$this->validator->validate($projectId, $input);
		$entry = new FixedEntry();
		$entry->setProjectId($projectId);
		$this->applyInput($entry, $input);
		return $this->fixedEntryMapper->insert($entry);
	}

	public function update(int $projectId, int $entryId, string $userId, FixedEntryInput $input): FixedEntry {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		$entry = $this->findEditableEntry($membership, $entryId);
		$this->projectAccess->requireEditPermission($membership, $input->memberId);
		$this->validator->validate($projectId, $input);
		$this->applyInput($entry, $input);
		return $this->fixedEntryMapper->update($entry);
	}

	public function delete(int $projectId, int $entryId, string $userId): FixedEntry {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		return $this->fixedEntryMapper->delete($this->findEditableEntry($membership, $entryId));
	}

	private function findEditableEntry(Member $membership, int $entryId): FixedEntry {
		$entry = $this->fixedEntryMapper->findInProject($entryId, $membership->getProjectId());
		if ($entry === null) {
			throw new NotFoundException($this->l10n->t('The entry does not exist.'));
		}
		$this->projectAccess->requireEditPermission($membership, $entry->getMemberId());
		return $entry;
	}

	private function applyInput(FixedEntry $entry, FixedEntryInput $input): void {
		$entry->setTitle($input->title);
		$entry->setAmountCents($input->amountCents);
		$entry->setType($input->type->value);
		$entry->setMemberId($input->memberId);
		$entry->setCategoryId($input->categoryId);
	}
}
