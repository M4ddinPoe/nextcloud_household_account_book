<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\Node;
use OCP\Files\NotFoundException as FileNotFoundException;
use OCP\Files\NotPermittedException;
use OCP\IL10N;

/**
 * Reads import files from and writes export files to the user's Nextcloud files.
 */
class UserFiles {
	private const MAXIMUM_IMPORT_BYTES = 20 * 1024 * 1024;

	public function __construct(
		private IRootFolder $rootFolder,
		private IL10N $l10n,
	) {
	}

	public function read(string $userId, string $path): string {
		$file = $this->find($userId, $path);
		if (!$file instanceof File) {
			throw new InvalidTransferException($this->l10n->t('Please choose a file.'));
		}
		if ($file->getSize() > self::MAXIMUM_IMPORT_BYTES) {
			throw new InvalidTransferException($this->l10n->t('The file is too large.'));
		}
		try {
			return $file->getContent();
		} catch (NotPermittedException) {
			throw new AccessDeniedException($this->l10n->t('You are not allowed to read this file.'));
		}
	}

	/**
	 * Saves a new file in the folder; an existing file with the same name is kept and the new one gets a number.
	 *
	 * @return string path of the new file relative to the user's files
	 */
	public function saveNew(string $userId, string $folderPath, string $fileName, string $content): string {
		$folder = $this->find($userId, $folderPath);
		if (!$folder instanceof Folder) {
			throw new InvalidTransferException($this->l10n->t('Please choose a folder.'));
		}
		try {
			$file = $folder->newFile($folder->getNonExistingName($fileName), $content);
		} catch (NotPermittedException) {
			throw new AccessDeniedException($this->l10n->t('You are not allowed to save files in this folder.'));
		}
		return (string)$this->rootFolder->getUserFolder($userId)->getRelativePath($file->getPath());
	}

	private function find(string $userId, string $path): Node {
		try {
			return $this->rootFolder->getUserFolder($userId)->get($path);
		} catch (FileNotFoundException) {
			throw new NotFoundException($this->l10n->t('The file or folder does not exist.'));
		}
	}
}
