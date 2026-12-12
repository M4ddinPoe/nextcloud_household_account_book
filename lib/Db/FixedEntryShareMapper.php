<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<FixedEntryShare>
 */
class FixedEntryShareMapper extends QBMapper {
	public const TABLE_NAME = 'hab_fixed_entry_shares';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, self::TABLE_NAME, FixedEntryShare::class);
	}

	/**
	 * @return list<FixedEntryShare>
	 */
	public function findAllForProject(int $projectId): array {
		return $this->findAllWhere('project_id', $projectId);
	}

	/**
	 * @return list<FixedEntryShare>
	 */
	public function findAllForEntry(int $fixedEntryId): array {
		return $this->findAllWhere('fixed_entry_id', $fixedEntryId);
	}

	public function deleteForEntry(int $fixedEntryId): void {
		$query = $this->db->getQueryBuilder();
		$query->delete(self::TABLE_NAME)
			->where($query->expr()->eq('fixed_entry_id', $query->createNamedParameter($fixedEntryId, IQueryBuilder::PARAM_INT)));
		$query->executeStatement();
	}

	/**
	 * @return list<FixedEntryShare>
	 */
	private function findAllWhere(string $column, int $value): array {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq($column, $query->createNamedParameter($value, IQueryBuilder::PARAM_INT)))
			->orderBy('id');
		return $this->findEntities($query);
	}
}
