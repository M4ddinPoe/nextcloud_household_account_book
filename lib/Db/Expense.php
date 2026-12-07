<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use DateTimeImmutable;
use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * A variable expense paid by one member and divided among the members in its shares.
 *
 * @method int getProjectId()
 * @method void setProjectId(int $projectId)
 * @method int getPayerMemberId()
 * @method void setPayerMemberId(int $payerMemberId)
 * @method string getTitle()
 * @method void setTitle(string $title)
 * @method int getAmountCents()
 * @method void setAmountCents(int $amountCents)
 * @method int|null getCategoryId()
 * @method void setCategoryId(?int $categoryId)
 * @method DateTimeImmutable|null getExpenseDate()
 * @method void setExpenseDate(DateTimeImmutable $expenseDate)
 * @method string getSplitMode()
 * @method void setSplitMode(string $splitMode)
 */
class Expense extends Entity {
	public const DATE_FORMAT = 'Y-m-d';

	protected int $projectId = 0;
	protected int $payerMemberId = 0;
	protected string $title = '';
	protected int $amountCents = 0;
	protected ?int $categoryId = null;
	protected ?DateTimeImmutable $expenseDate = null;
	protected string $splitMode = '';

	public function __construct() {
		$this->addType('projectId', Types::INTEGER);
		$this->addType('payerMemberId', Types::INTEGER);
		$this->addType('title', Types::STRING);
		$this->addType('amountCents', Types::INTEGER);
		$this->addType('categoryId', Types::INTEGER);
		$this->addType('expenseDate', Types::DATE_IMMUTABLE);
		$this->addType('splitMode', Types::STRING);
	}

	public function formattedDate(): string {
		return $this->getExpenseDate()?->format(self::DATE_FORMAT) ?? '';
	}
}
