<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryShare;
use OCA\HouseholdAccountBook\Db\FixedEntryShareMapper;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\IDBConnection;
use OCP\IL10N;

/**
 * Fixed income and expenses: every member may read them, admins edit all of them,
 * other members only the entries they pay or receive themselves.
 */
class FixedEntryService {
	use RunsInTransaction;

	public function __construct(
		private FixedEntryMapper $fixedEntryMapper,
		private FixedEntryShareMapper $shareMapper,
		private FixedEntryValidator $validator,
		private ProjectAccess $projectAccess,
		private IDBConnection $db,
		private IL10N $l10n,
	) {
	}

	/**
	 * @return list<FixedEntryDetails>
	 */
	public function findAll(int $projectId, string $userId): array {
		$this->projectAccess->requireMembership($projectId, $userId);
		$sharesByEntry = [];
		foreach ($this->shareMapper->findAllForProject($projectId) as $share) {
			$sharesByEntry[$share->getFixedEntryId()][] = $share;
		}
		return array_map(
			fn (FixedEntry $entry) => new FixedEntryDetails($entry, $sharesByEntry[$entry->getId()] ?? []),
			$this->fixedEntryMapper->findAllForProject($projectId),
		);
	}

	public function create(int $projectId, string $userId, FixedEntryInput $input): FixedEntryDetails {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		$this->projectAccess->requireEditPermission($membership, $input->payerMemberId);
		$this->validator->validate($projectId, $input);
		$entry = new FixedEntry();
		$entry->setProjectId($projectId);
		$this->applyInput($entry, $input);
		return $this->inTransaction(function () use ($entry, $input) {
			$savedEntry = $this->fixedEntryMapper->insert($entry);
			return new FixedEntryDetails($savedEntry, $this->insertShares($savedEntry, $input));
		});
	}

	public function update(int $projectId, int $entryId, string $userId, FixedEntryInput $input): FixedEntryDetails {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		$entry = $this->findEditableEntry($membership, $entryId);
		$this->projectAccess->requireEditPermission($membership, $input->payerMemberId);
		$this->validator->validate($projectId, $input);
		$this->applyInput($entry, $input);
		return $this->inTransaction(function () use ($entry, $input) {
			$savedEntry = $this->fixedEntryMapper->update($entry);
			$this->shareMapper->deleteForEntry($savedEntry->getId());
			return new FixedEntryDetails($savedEntry, $this->insertShares($savedEntry, $input));
		});
	}

	public function delete(int $projectId, int $entryId, string $userId): FixedEntryDetails {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		$entry = $this->findEditableEntry($membership, $entryId);
		$shares = $this->shareMapper->findAllForEntry($entryId);
		return $this->inTransaction(function () use ($entry, $shares) {
			$this->shareMapper->deleteForEntry($entry->getId());
			return new FixedEntryDetails($this->fixedEntryMapper->delete($entry), $shares);
		});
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
		$entry->setMemberId($input->payerMemberId);
		$entry->setCategoryId($input->categoryId);
		$entry->setSplitMode($input->type->isExpense() ? $input->splitMode?->value : null);
	}

	/**
	 * @return list<FixedEntryShare>
	 */
	private function insertShares(FixedEntry $entry, FixedEntryInput $input): array {
		if (!$input->type->isExpense()) {
			return [];
		}
		return array_map(
			fn (ExpenseShareInput $share) => $this->shareMapper->insert(
				FixedEntryShare::create($entry->getProjectId(), $entry->getId(), $share->memberId, $share->basisPoints),
			),
			$input->shares,
		);
	}
}
