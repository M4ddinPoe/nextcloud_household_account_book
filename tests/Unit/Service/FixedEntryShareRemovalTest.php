<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service;

use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryMapper;
use OCA\HouseholdAccountBook\Db\FixedEntryShare;
use OCA\HouseholdAccountBook\Db\FixedEntryShareMapper;
use OCA\HouseholdAccountBook\Service\FixedEntryShareRemoval;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FixedEntryShareRemovalTest extends TestCase {
	private const PROJECT_ID = 5;

	private FixedEntryMapper&MockObject $fixedEntryMapper;
	private FixedEntryShareMapper&MockObject $shareMapper;
	private FixedEntryShareRemoval $removal;

	protected function setUp(): void {
		$this->fixedEntryMapper = $this->createMock(FixedEntryMapper::class);
		$this->fixedEntryMapper->method('findAllForProject')->willReturn([$this->entry(10, 'equal'), $this->entry(11, 'percentage'), $this->entry(12, 'percentage')]);
		$this->shareMapper = $this->createMock(FixedEntryShareMapper::class);
		$this->removal = new FixedEntryShareRemoval($this->fixedEntryMapper, $this->shareMapper);
	}

	public function testRemovesSharesOfTheMemberAndScalesUpRemainingPercentages(): void {
		$removedEqualShare = $this->share(10, 2, null);
		$removedPercentageShare = $this->share(11, 2, 5000);
		$this->shareMapper->method('findAllForProject')->willReturn([
			$this->share(10, 1, null), $removedEqualShare,
			$this->share(11, 1, 3000), $removedPercentageShare, $this->share(11, 3, 2000),
			$this->share(12, 1, 10000),
		]);
		$deleted = [];
		$this->shareMapper->method('delete')->willReturnCallback(function (FixedEntryShare $share) use (&$deleted) {
			$deleted[] = $share;
			return $share;
		});
		$updated = [];
		$this->shareMapper->method('update')->willReturnCallback(function (FixedEntryShare $share) use (&$updated) {
			$updated[] = [$share->getMemberId(), $share->getBasisPoints()];
			return $share;
		});

		$this->removal->removeMember(self::PROJECT_ID, 2);

		$this->assertSame([$removedEqualShare, $removedPercentageShare], $deleted);
		$this->assertSame([[1, 6000], [3, 4000]], $updated);
	}

	public function testLeavesExpenseWithoutParticipantsWhenTheMemberWasTheOnlyOne(): void {
		$this->shareMapper->method('findAllForProject')->willReturn([$this->share(12, 2, 10000)]);
		$this->shareMapper->expects($this->once())->method('delete');
		$this->shareMapper->expects($this->never())->method('update');

		$this->removal->removeMember(self::PROJECT_ID, 2);
	}

	private function entry(int $id, string $splitMode): FixedEntry {
		$entry = new FixedEntry();
		$entry->setId($id);
		$entry->setSplitMode($splitMode);
		return $entry;
	}

	private function share(int $entryId, int $memberId, ?int $basisPoints): FixedEntryShare {
		return FixedEntryShare::create(self::PROJECT_ID, $entryId, $memberId, $basisPoints);
	}
}
