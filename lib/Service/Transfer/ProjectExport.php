<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use JsonSerializable;

/**
 * All data of one household account book as written to an export file.
 */
final class ProjectExport implements JsonSerializable {
	private const FORBIDDEN_FILE_NAME_CHARACTERS = '/[\\\\\/:*?"<>|\x00-\x1F]/u';

	/**
	 * @param array<string, mixed> $data
	 */
	public function __construct(
		private string $projectTitle,
		private string $exportDate,
		private array $data,
	) {
	}

	/**
	 * @return string e.g. "Family 2026-12-08.json", without characters that are not allowed in file names
	 */
	public function fileName(): string {
		$title = trim((string)preg_replace(self::FORBIDDEN_FILE_NAME_CHARACTERS, '-', $this->projectTitle));
		return sprintf('%s %s.json', $title === '' ? 'export' : $title, $this->exportDate);
	}

	public function content(): string {
		return json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
	}

	/**
	 * @return array{fileName: string, content: string}
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return ['fileName' => $this->fileName(), 'content' => $this->content()];
	}
}
