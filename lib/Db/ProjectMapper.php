<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Project>
 */
class ProjectMapper extends QBMapper {
	public const TABLE_NAME = 'hab_projects';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, self::TABLE_NAME, Project::class);
	}

	/**
	 * @return list<Project>
	 */
	public function findAllForUser(string $userId): array {
		$query = $this->db->getQueryBuilder();
		$query->select('project.*')
			->from(self::TABLE_NAME, 'project')
			->innerJoin('project', MemberMapper::TABLE_NAME, 'member', $query->expr()->eq('member.project_id', 'project.id'))
			->where($query->expr()->eq('member.user_id', $query->createNamedParameter($userId, IQueryBuilder::PARAM_STR)))
			->orderBy('project.id');
		return $this->findEntities($query);
	}

	/**
	 * @return list<int>
	 */
	public function findAllIds(): array {
		$query = $this->db->getQueryBuilder();
		$query->select('id')->from(self::TABLE_NAME);
		$result = $query->executeQuery();
		$ids = array_map(fn (array $row) => (int)$row['id'], $result->fetchAll());
		$result->closeCursor();
		return $ids;
	}

	public function findById(int $projectId): Project {
		$query = $this->db->getQueryBuilder();
		$query->select('*')
			->from(self::TABLE_NAME)
			->where($query->expr()->eq('id', $query->createNamedParameter($projectId, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($query);
	}
}
