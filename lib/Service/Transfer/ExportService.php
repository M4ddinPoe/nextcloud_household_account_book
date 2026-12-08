<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

/**
 * Exports a household account book for download or into the user's Nextcloud files; only the admin may do this.
 */
class ExportService {
	public function __construct(
		private ProjectExporter $exporter,
		private UserFiles $userFiles,
	) {
	}

	public function export(int $projectId, string $userId): ProjectExport {
		return $this->exporter->export($projectId, $userId);
	}

	/**
	 * @return string path of the saved file relative to the user's files
	 */
	public function saveToFiles(int $projectId, string $userId, string $folderPath): string {
		$export = $this->exporter->export($projectId, $userId);
		return $this->userFiles->saveNew($userId, $folderPath, $export->fileName(), $export->content());
	}
}
