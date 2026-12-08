<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Category>
 */
class CategoryMapper extends QBMapper {
	public const TABLE_NAME = 'hab_categories';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, self::TABLE_NAME, Category::class);
	}

	/**
	 * @return list<Category>
	 */
	public function findAllForProject(int $projectId): array {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->orderBy('sort_order')
			->addOrderBy('id');
		return $this->findEntities($query);
	}

	/**
	 * @return list<Category> the categories of all projects, for migrations
	 */
	public function findAllOfAllProjects(): array {
		$query = $this->db->getQueryBuilder();
		$query->select('*')->from(self::TABLE_NAME);
		return $this->findEntities($query);
	}

	public function findInProject(int $categoryId, int $projectId): ?Category {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('id', $query->createNamedParameter($categoryId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)));
		try {
			return $this->findEntity($query);
		} catch (DoesNotExistException) {
			return null;
		}
	}

	/**
	 * @param list<int> $categoryIds
	 */
	public function deleteByIds(int $projectId, array $categoryIds): void {
		$query = $this->db->getQueryBuilder();
		$query->delete(self::TABLE_NAME)
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->in('id', $query->createNamedParameter($categoryIds, IQueryBuilder::PARAM_INT_ARRAY)));
		$query->executeStatement();
	}
}
