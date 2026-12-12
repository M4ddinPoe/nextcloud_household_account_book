<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<FixedEntry>
 */
class FixedEntryMapper extends QBMapper {
	public const TABLE_NAME = 'hab_fixed_entries';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, self::TABLE_NAME, FixedEntry::class);
	}

	/**
	 * @return list<FixedEntry>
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
	 * @return list<FixedEntry>
	 */
	public function findAllOfAllProjects(): array {
		$query = $this->db->getQueryBuilder();
		$query->select('*')->from(self::TABLE_NAME)->orderBy('id');
		return $this->findEntities($query);
	}

	public function findInProject(int $entryId, int $projectId): ?FixedEntry {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('id', $query->createNamedParameter($entryId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)));
		try {
			return $this->findEntity($query);
		} catch (DoesNotExistException) {
			return null;
		}
	}

	/**
	 * Turns all entries of a member into entries shared by the whole household.
	 */
	public function unassignMember(int $projectId, int $memberId): void {
		$query = $this->db->getQueryBuilder();
		$query->update(self::TABLE_NAME)
			->set('member_id', $query->createNamedParameter(null, IQueryBuilder::PARAM_NULL))
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->eq('member_id', $query->createNamedParameter($memberId, IQueryBuilder::PARAM_INT)));
		$query->executeStatement();
	}

	/**
	 * Removes the given categories from all entries; the entries themselves are kept.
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
