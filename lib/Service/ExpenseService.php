<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use Closure;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseMapper;
use OCA\HouseholdAccountBook\Db\ExpenseShare;
use OCA\HouseholdAccountBook\Db\ExpenseShareMapper;
use OCA\HouseholdAccountBook\Db\Member;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\IDBConnection;
use OCP\IL10N;

/**
 * Variable expenses: every member may read them, admins edit all of them,
 * other members only the expenses they paid themselves.
 */
class ExpenseService {
	public function __construct(
		private ExpenseMapper $expenseMapper,
		private ExpenseShareMapper $shareMapper,
		private ExpenseValidator $validator,
		private ProjectAccess $projectAccess,
		private IDBConnection $db,
		private IL10N $l10n,
	) {
	}

	/**
	 * @return list<ExpenseDetails> newest expenses first
	 */
	public function findAll(int $projectId, string $userId): array {
		$this->projectAccess->requireMembership($projectId, $userId);
		$sharesByExpense = [];
		foreach ($this->shareMapper->findAllForProject($projectId) as $share) {
			$sharesByExpense[$share->getExpenseId()][] = $share;
		}
		return array_map(
			fn (Expense $expense) => new ExpenseDetails($expense, $sharesByExpense[$expense->getId()] ?? []),
			$this->expenseMapper->findAllForProject($projectId),
		);
	}

	public function create(int $projectId, string $userId, ExpenseInput $input): ExpenseDetails {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		$this->projectAccess->requireEditPermission($membership, $input->payerMemberId);
		$this->validator->validate($projectId, $input);
		$expense = new Expense();
		$expense->setProjectId($projectId);
		$this->applyInput($expense, $input);
		return $this->inTransaction(function () use ($expense, $input) {
			$savedExpense = $this->expenseMapper->insert($expense);
			return new ExpenseDetails($savedExpense, $this->insertShares($savedExpense, $input));
		});
	}

	public function update(int $projectId, int $expenseId, string $userId, ExpenseInput $input): ExpenseDetails {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		$expense = $this->findEditableExpense($membership, $expenseId);
		$this->projectAccess->requireEditPermission($membership, $input->payerMemberId);
		$this->validator->validate($projectId, $input);
		$this->applyInput($expense, $input);
		return $this->inTransaction(function () use ($expense, $input) {
			$savedExpense = $this->expenseMapper->update($expense);
			$this->shareMapper->deleteForExpense($savedExpense->getId());
			return new ExpenseDetails($savedExpense, $this->insertShares($savedExpense, $input));
		});
	}

	public function delete(int $projectId, int $expenseId, string $userId): ExpenseDetails {
		$membership = $this->projectAccess->requireMembership($projectId, $userId);
		$expense = $this->findEditableExpense($membership, $expenseId);
		$shares = $this->shareMapper->findAllForExpense($expenseId);
		return $this->inTransaction(function () use ($expense, $shares) {
			$this->shareMapper->deleteForExpense($expense->getId());
			return new ExpenseDetails($this->expenseMapper->delete($expense), $shares);
		});
	}

	private function findEditableExpense(Member $membership, int $expenseId): Expense {
		$expense = $this->expenseMapper->findInProject($expenseId, $membership->getProjectId());
		if ($expense === null) {
			throw new NotFoundException($this->l10n->t('The expense does not exist.'));
		}
		$this->projectAccess->requireEditPermission($membership, $expense->getPayerMemberId());
		return $expense;
	}

	private function applyInput(Expense $expense, ExpenseInput $input): void {
		$expense->setTitle($input->title);
		$expense->setAmountCents($input->amountCents);
		$expense->setCategoryId($input->categoryId);
		$expense->setExpenseDate($input->date);
		$expense->setPayerMemberId($input->payerMemberId);
		$expense->setSplitMode($input->splitMode->value);
	}

	/**
	 * @return list<ExpenseShare>
	 */
	private function insertShares(Expense $expense, ExpenseInput $input): array {
		return array_map(
			fn (ExpenseShareInput $share) => $this->shareMapper->insert(
				ExpenseShare::create($expense->getProjectId(), $expense->getId(), $share->memberId, $share->basisPoints),
			),
			$input->shares,
		);
	}

	/**
	 * @template T
	 * @param Closure(): T $action
	 * @return T
	 */
	private function inTransaction(Closure $action): mixed {
		$this->db->beginTransaction();
		try {
			$result = $action();
			$this->db->commit();
			return $result;
		} catch (\Throwable $exception) {
			$this->db->rollBack();
			throw $exception;
		}
	}
}
