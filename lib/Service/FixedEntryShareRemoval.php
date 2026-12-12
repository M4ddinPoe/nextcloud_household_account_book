<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryShare;
use OCA\HouseholdAccountBook\Db\FixedEntryShareMapper;

/**
 * Takes a member out of the fixed expenses they share. The other participants keep their shares;
 * percentages are scaled up so that they add up to 100 % again. The caller provides the transaction.
 */
class FixedEntryShareRemoval {
	public function __construct(
		private FixedEntryMapper $fixedEntryMapper,
		private FixedEntryShareMapper $shareMapper,
	) {
	}

	public function removeMember(int $projectId, int $memberId): void {
		$percentageEntryIds = array_map(
			static fn (FixedEntry $entry): int => $entry->getId(),
			array_filter($this->fixedEntryMapper->findAllForProject($projectId), static fn (FixedEntry $entry) => $entry->getSplitMode() === ExpenseSplitMode::Percentage->value),
		);
		foreach ($this->sharesByEntry($projectId) as $entryId => $shares) {
			$remainingShares = array_values(array_filter($shares, static fn (FixedEntryShare $share) => $share->getMemberId() !== $memberId));
			if (count($remainingShares) === count($shares)) {
				continue;
			}
			$this->deleteSharesOf($shares, $memberId);
			if ($remainingShares !== [] && in_array($entryId, $percentageEntryIds, true)) {
				$this->rescale($remainingShares);
			}
		}
	}

	/**
	 * @return array<int, list<FixedEntryShare>>
	 */
	private function sharesByEntry(int $projectId): array {
		$sharesByEntry = [];
		foreach ($this->shareMapper->findAllForProject($projectId) as $share) {
			$sharesByEntry[$share->getFixedEntryId()][] = $share;
		}
		return $sharesByEntry;
	}

	/**
	 * @param list<FixedEntryShare> $shares
	 */
	private function deleteSharesOf(array $shares, int $memberId): void {
		foreach ($shares as $share) {
			if ($share->getMemberId() === $memberId) {
				$this->shareMapper->delete($share);
			}
		}
	}

	/**
	 * @param list<FixedEntryShare> $shares
	 */
	private function rescale(array $shares): void {
		$basisPoints = BasisPointsAllocation::proportionally(array_map(static fn (FixedEntryShare $share): int => $share->getBasisPoints() ?? 0, $shares));
		foreach ($shares as $index => $share) {
			$share->setBasisPoints($basisPoints[$index]);
			$this->shareMapper->update($share);
		}
	}
}
