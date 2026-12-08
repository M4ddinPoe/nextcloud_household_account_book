<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use JsonSerializable;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * A category of a household account book. Categories form a tree: top level
 * categories have no parent id.
 *
 * @method int getProjectId()
 * @method void setProjectId(int $projectId)
 * @method int|null getParentId()
 * @method void setParentId(?int $parentId)
 * @method string getName()
 * @method void setName(string $name)
 *
 * @psalm-import-type HouseholdAccountBookCategory from ResponseDefinitions
 */
class Category extends Entity implements JsonSerializable {
	protected int $projectId = 0;
	protected ?int $parentId = null;
	protected string $name = '';

	public function __construct() {
		$this->addType('projectId', Types::INTEGER);
		$this->addType('parentId', Types::INTEGER);
		$this->addType('name', Types::STRING);
	}

	public static function create(int $projectId, ?int $parentId, string $name): self {
		$category = new self();
		$category->setProjectId($projectId);
		$category->setParentId($parentId);
		$category->setName($name);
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
		];
	}
}
