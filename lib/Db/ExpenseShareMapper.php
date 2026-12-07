<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<ExpenseShare>
 */
class ExpenseShareMapper extends QBMapper {
	public const TABLE_NAME = 'hab_expense_shares';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, self::TABLE_NAME, ExpenseShare::class);
	}

	/**
	 * @return list<ExpenseShare>
	 */
	public function findAllForProject(int $projectId): array {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->orderBy('id');
		return $this->findEntities($query);
	}

	/**
	 * @return list<ExpenseShare>
	 */
	public function findAllForExpense(int $expenseId): array {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('expense_id', $query->createNamedParameter($expenseId, IQueryBuilder::PARAM_INT)))
			->orderBy('id');
		return $this->findEntities($query);
	}

	public function deleteForExpense(int $expenseId): void {
		$query = $this->db->getQueryBuilder();
		$query->delete(self::TABLE_NAME)
			->where($query->expr()->eq('expense_id', $query->createNamedParameter($expenseId, IQueryBuilder::PARAM_INT)));
		$query->executeStatement();
	}

	public function hasSharesOf(int $projectId, int $memberId): bool {
		$query = $this->db->getQueryBuilder();
		$query->select('id')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->eq('member_id', $query->createNamedParameter($memberId, IQueryBuilder::PARAM_INT)))
			->setMaxResults(1);
		$result = $query->executeQuery();
		$found = $result->fetchOne() !== false;
		$result->closeCursor();
		return $found;
	}
}
