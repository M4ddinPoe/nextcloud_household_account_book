<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * A recurring income or expense of a household account book. The member pays the expense or
 * receives the income; without a member id the entry belongs to the whole household.
 * Expenses are split among members like variable expenses, the split mode is null for income.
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
 * @method string|null getSplitMode()
 * @method void setSplitMode(?string $splitMode)
 */
class FixedEntry extends Entity {
	protected int $projectId = 0;
	protected ?int $memberId = null;
	protected string $type = '';
	protected string $title = '';
	protected int $amountCents = 0;
	protected ?int $categoryId = null;
	protected ?string $splitMode = null;

	public function __construct() {
		$this->addType('projectId', Types::INTEGER);
		$this->addType('memberId', Types::INTEGER);
		$this->addType('type', Types::STRING);
		$this->addType('title', Types::STRING);
		$this->addType('amountCents', Types::INTEGER);
		$this->addType('categoryId', Types::INTEGER);
		$this->addType('splitMode', Types::STRING);
	}
}
