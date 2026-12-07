<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Expense>
 */
class ExpenseMapper extends QBMapper {
	public const TABLE_NAME = 'hab_expenses';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, self::TABLE_NAME, Expense::class);
	}

	/**
	 * @return list<Expense> newest expenses first
	 */
	public function findAllForProject(int $projectId): array {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->orderBy('expense_date', 'DESC')
			->addOrderBy('id', 'DESC');
		return $this->findEntities($query);
	}

	public function findInProject(int $expenseId, int $projectId): ?Expense {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('id', $query->createNamedParameter($expenseId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)));
		try {
			return $this->findEntity($query);
		} catch (DoesNotExistException) {
			return null;
		}
	}

	public function hasExpensesPaidBy(int $projectId, int $memberId): bool {
		$query = $this->db->getQueryBuilder();
		$query->select('id')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->eq('payer_member_id', $query->createNamedParameter($memberId, IQueryBuilder::PARAM_INT)))
			->setMaxResults(1);
		$result = $query->executeQuery();
		$found = $result->fetchOne() !== false;
		$result->closeCursor();
		return $found;
	}

	/**
	 * Removes the given categories from all expenses; the expenses themselves are kept.
	 *
	 * @param list<int> $categoryIds
	 */
	public function unassignCategories(int $projectId, array $categoryIds): void {
		$query = $this->db->getQueryBuilder();
		$query->update(self::TABLE_NAME)
			->set('category_id', $query->createNamedParameter(null, IQueryBuilder::PARAM_NULL))
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->in('category_id', $query->createNamedParameter($categoryIds, IQueryBuilder::PARAM_INT_ARRAY)));
		$query->executeStatement();
	}
}
