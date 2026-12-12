<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use JsonSerializable;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * A member who bears part of a fixed expense. With an unequal split the member's part
 * is given in basis points (1 percent = 100); with an equal split it is null.
 *
 * @method int getProjectId()
 * @method void setProjectId(int $projectId)
 * @method int getFixedEntryId()
 * @method void setFixedEntryId(int $fixedEntryId)
 * @method int getMemberId()
 * @method void setMemberId(int $memberId)
 * @method int|null getBasisPoints()
 * @method void setBasisPoints(?int $basisPoints)
 *
 * @psalm-import-type HouseholdAccountBookExpenseShare from ResponseDefinitions
 */
class FixedEntryShare extends Entity implements JsonSerializable {
	protected int $projectId = 0;
	protected int $fixedEntryId = 0;
	protected int $memberId = 0;
	protected ?int $basisPoints = null;

	public function __construct() {
		$this->addType('projectId', Types::INTEGER);
		$this->addType('fixedEntryId', Types::INTEGER);
		$this->addType('memberId', Types::INTEGER);
		$this->addType('basisPoints', Types::INTEGER);
	}

	public static function create(int $projectId, int $fixedEntryId, int $memberId, ?int $basisPoints): self {
		$share = new self();
		$share->setProjectId($projectId);
		$share->setFixedEntryId($fixedEntryId);
		$share->setMemberId($memberId);
		$share->setBasisPoints($basisPoints);
		return $share;
	}

	/**
	 * @return HouseholdAccountBookExpenseShare
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'memberId' => $this->getMemberId(),
			'basisPoints' => $this->getBasisPoints(),
		];
	}
}
