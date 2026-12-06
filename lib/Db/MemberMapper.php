<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\DoesNotExistException;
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

	public function findMembership(int $projectId, string $userId): ?Member {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->eq('user_id', $query->createNamedParameter($userId, IQueryBuilder::PARAM_STR)));
		return $this->findSingleOrNull($query);
	}

	public function findInProject(int $memberId, int $projectId): ?Member {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('id', $query->createNamedParameter($memberId, IQueryBuilder::PARAM_INT)))
			->andWhere($query->expr()->eq('project_id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)));
		return $this->findSingleOrNull($query);
	}

	private function findSingleOrNull(IQueryBuilder $query): ?Member {
		try {
			return $this->findEntity($query);
		} catch (DoesNotExistException) {
			return null;
		}
	}
}
