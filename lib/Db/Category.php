<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use JsonSerializable;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * A category of a household account book. Categories form a tree: top level
 * categories have no parent id. Siblings are shown in ascending sort order.
 *
 * @method int getProjectId()
 * @method void setProjectId(int $projectId)
 * @method int|null getParentId()
 * @method void setParentId(?int $parentId)
 * @method string getName()
 * @method void setName(string $name)
 * @method int getSortOrder()
 * @method void setSortOrder(int $sortOrder)
 *
 * @psalm-import-type HouseholdAccountBookCategory from ResponseDefinitions
 */
class Category extends Entity implements JsonSerializable {
	protected int $projectId = 0;
	protected ?int $parentId = null;
	protected string $name = '';
	protected int $sortOrder = 0;

	public function __construct() {
		$this->addType('projectId', Types::INTEGER);
		$this->addType('parentId', Types::INTEGER);
		$this->addType('name', Types::STRING);
		$this->addType('sortOrder', Types::INTEGER);
	}

	public static function create(int $projectId, ?int $parentId, string $name, int $sortOrder = 0): self {
		$category = new self();
		$category->setProjectId($projectId);
		$category->setParentId($parentId);
		$category->setName($name);
		$category->setSortOrder($sortOrder);
		return $category;
	}

	/**
	 * @return HouseholdAccountBookCategory
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'id' => $this->getId(),
			'parentId' => $this->getParentId(),
			'name' => $this->getName(),
			'sortOrder' => $this->getSortOrder(),
		];
	}
}
