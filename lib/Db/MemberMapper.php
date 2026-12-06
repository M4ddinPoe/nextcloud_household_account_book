<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Member>
 */
class MemberMapper extends QBMapper {
	public const TABLE_NAME = 'hab_members';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, self::TABLE_NAME, Member::class);
	}

	/**
	 * @return list<Member>
	 */
	public function findAllForProject(int $projectId): array {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->orderBy('id');
		return $this->findEntities($query);
	}
}
