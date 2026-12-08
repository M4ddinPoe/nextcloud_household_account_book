<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCP\IL10N;
use OCP\IRequest;

/**
 * Reads the file that was uploaded for an import.
 */
class UploadedImportFile {
	private const FIELD_NAME = 'file';
	private const MAXIMUM_BYTES = 20 * 1024 * 1024;

	public function __construct(
		private IL10N $l10n,
	) {
	}

	public function read(IRequest $request): string {
		$upload = $request->getUploadedFile(self::FIELD_NAME);
		if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null)) {
			throw new InvalidTransferException($this->l10n->t('Please choose a file.'));
		}
		if ((int)($upload['size'] ?? 0) > self::MAXIMUM_BYTES) {
			throw new InvalidTransferException($this->l10n->t('The file is too large.'));
		}
		$content = file_get_contents($upload['tmp_name']);
		return $content === false ? throw new InvalidTransferException($this->l10n->t('Please choose a file.')) : $content;
	}
}
