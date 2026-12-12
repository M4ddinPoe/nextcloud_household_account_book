<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use Closure;
use OCP\IDBConnection;

/**
 * Runs an action in a database transaction and rolls it back on any error.
 *
 * @property IDBConnection $db
 */
trait RunsInTransaction {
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
