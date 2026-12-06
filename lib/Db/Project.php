<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use JsonSerializable;
use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * @method string getTitle()
 * @method void setTitle(string $title)
 * @method string getCreatedBy()
 * @method void setCreatedBy(string $createdBy)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $createdAt)
 */
class Project extends Entity implements JsonSerializable {
	protected string $title = '';
	protected string $createdBy = '';
	protected int $createdAt = 0;

	public function __construct() {
		$this->addType('title', Types::STRING);
		$this->addType('createdBy', Types::STRING);
		$this->addType('createdAt', Types::INTEGER);
	}

	/**
	 * @return array{id: int, title: string}
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'id' => $this->getId(),
			'title' => $this->getTitle(),
		];
	}
}
