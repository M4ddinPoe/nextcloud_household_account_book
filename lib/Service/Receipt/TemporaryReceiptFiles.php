<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Receipt;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Security\ISecureRandom;

/**
 * Keeps receipt images in a hidden folder of the user while a Nextcloud AI task reads them.
 * Nextcloud AI tasks only accept files the user can access, so the app's own storage does not work here.
 */
class TemporaryReceiptFiles {
	public const FOLDER_PATH = '.household_account_book/receipts';
	private const MAXIMUM_AGE_SECONDS = 24 * 60 * 60;
	private const NAME_LENGTH = 16;

	public function __construct(
		private IRootFolder $rootFolder,
		private ISecureRandom $secureRandom,
		private ITimeFactory $timeFactory,
	) {
	}

	/**
	 * @return int id of the saved file
	 */
	public function save(string $userId, string $content, string $extension): int {
		$folder = $this->folder($userId);
		$name = $this->secureRandom->generate(self::NAME_LENGTH, ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS) . '.' . $extension;
		return $folder->newFile($name, $content)->getId();
	}

	/**
	 * Deletes the given files, but only those inside the receipt folder.
	 *
	 * @param list<int> $fileIds
	 */
	public function delete(string $userId, array $fileIds): void {
		$folder = $this->folder($userId);
		foreach ($fileIds as $fileId) {
			$file = $folder->getFirstNodeById($fileId);
			if ($file instanceof File && $file->getParent()->getId() === $folder->getId()) {
				$file->delete();
			}
		}
	}

	/**
	 * Deletes files left behind by recognitions that were never finished.
	 */
	public function deleteStale(string $userId): void {
		$oldestKept = $this->timeFactory->getTime() - self::MAXIMUM_AGE_SECONDS;
		foreach ($this->folder($userId)->getDirectoryListing() as $node) {
			if ($node instanceof File && $node->getMTime() < $oldestKept) {
				$node->delete();
			}
		}
	}

	private function folder(string $userId): Folder {
		$userFolder = $this->rootFolder->getUserFolder($userId);
		if ($userFolder->nodeExists(self::FOLDER_PATH)) {
			$folder = $userFolder->get(self::FOLDER_PATH);
			if ($folder instanceof Folder) {
				return $folder;
			}
		}
		return $userFolder->newFolder(self::FOLDER_PATH);
	}
}
