<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCP\IDBConnection;
use OCP\IL10N;
use Throwable;

/**
 * Adds the data of an export file or a Cospend CSV export to a household account book; only the admin may do this.
 * The import is all or nothing: if one entry is rejected, nothing is added.
 */
class ImportService {
	public function __construct(
		private ProjectAccess $projectAccess,
		private ExportFileParser $exportFileParser,
		private CospendCsvParser $cospendCsvParser,
		private ImportWriter $writer,
		private UserFiles $userFiles,
		private IDBConnection $db,
		private IL10N $l10n,
	) {
	}

	public function import(int $projectId, string $userId, string $format, string $content): ImportSummary {
		$this->projectAccess->requireAdmin($projectId, $userId);
		$data = $this->parse($format, $content);
		$this->db->beginTransaction();
		try {
			$summary = $this->writer->write($projectId, $userId, $data);
			$this->db->commit();
			return $summary;
		} catch (Throwable $exception) {
			$this->db->rollBack();
			throw $exception;
		}
	}

	/**
	 * @param string $path file in the user's Nextcloud files
	 */
	public function importFromFiles(int $projectId, string $userId, string $format, string $path): ImportSummary {
		$this->projectAccess->requireAdmin($projectId, $userId);
		return $this->import($projectId, $userId, $format, $this->userFiles->read($userId, $path));
	}

	private function parse(string $format, string $content): ImportData {
		return match (ImportFormat::tryFrom($format)) {
			ImportFormat::HouseholdAccountBook => $this->exportFileParser->parse($content),
			ImportFormat::Cospend => $this->cospendCsvParser->parse($content),
			null => throw new InvalidTransferException($this->l10n->t('Unknown import format: %s', [$format])),
		};
	}
}
