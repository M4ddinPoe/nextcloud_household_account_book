<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use JsonSerializable;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * A recurring income or expense of a household account book. Without a
 * member id the entry is shared by the whole household.
 *
 * @method int getProjectId()
 * @method void setProjectId(int $projectId)
 * @method int|null getMemberId()
 * @method void setMemberId(?int $memberId)
 * @method string getType()
 * @method void setType(string $type)
 * @method string getTitle()
 * @method void setTitle(string $title)
 * @method int getAmountCents()
 * @method void setAmountCents(int $amountCents)
 * @method int|null getCategoryId()
 * @method void setCategoryId(?int $categoryId)
 *
 * @psalm-import-type HouseholdAccountBookFixedEntry from ResponseDefinitions
 */
class FixedEntry extends Entity implements JsonSerializable {
	protected int $projectId = 0;
	protected ?int $memberId = null;
	protected string $type = '';
	protected string $title = '';
	protected int $amountCents = 0;
	protected ?int $categoryId = null;

	public function __construct() {
		$this->addType('projectId', Types::INTEGER);
		$this->addType('memberId', Types::INTEGER);
		$this->addType('type', Types::STRING);
		$this->addType('title', Types::STRING);
		$this->addType('amountCents', Types::INTEGER);
		$this->addType('categoryId', Types::INTEGER);
	}

	/**
	 * @return HouseholdAccountBookFixedEntry
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'id' => $this->getId(),
			'memberId' => $this->getMemberId(),
			'type' => $this->getType(),
			'title' => $this->getTitle(),
			'amountCents' => $this->getAmountCents(),
			'categoryId' => $this->getCategoryId(),
		];
	}
}
