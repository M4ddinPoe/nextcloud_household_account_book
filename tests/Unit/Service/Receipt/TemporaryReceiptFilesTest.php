<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Receipt;

use OCA\HouseholdAccountBook\Service\Receipt\TemporaryReceiptFiles;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TemporaryReceiptFilesTest extends TestCase {
	private const NOW = 1_800_000_000;

	private Folder&MockObject $userFolder;
	private Folder&MockObject $receiptFolder;
	private TemporaryReceiptFiles $files;

	protected function setUp(): void {
		$this->receiptFolder = $this->createMock(Folder::class);
		$this->receiptFolder->method('getId')->willReturn(10);
		$this->userFolder = $this->createMock(Folder::class);
		$rootFolder = $this->createMock(IRootFolder::class);
		$rootFolder->method('getUserFolder')->with('alice')->willReturn($this->userFolder);
		$secureRandom = $this->createMock(ISecureRandom::class);
		$secureRandom->method('generate')->willReturn('abc123');
		$timeFactory = $this->createMock(ITimeFactory::class);
		$timeFactory->method('getTime')->willReturn(self::NOW);
		$this->files = new TemporaryReceiptFiles($rootFolder, $secureRandom, $timeFactory);
	}

	public function testCreatesTheHiddenFolderAndSavesTheImageUnderARandomName(): void {
		$this->userFolder->method('nodeExists')->with('.household_account_book/receipts')->willReturn(false);
		$this->userFolder->expects($this->once())->method('newFolder')->with('.household_account_book/receipts')->willReturn($this->receiptFolder);
		$savedFile = $this->createMock(File::class);
		$savedFile->method('getId')->willReturn(42);
		$this->receiptFolder->expects($this->once())->method('newFile')->with('abc123.jpg', 'jpeg-bytes')->willReturn($savedFile);

		$this->assertSame(42, $this->files->save('alice', 'jpeg-bytes', 'jpg'));
	}

	public function testDeletesOnlyFilesInsideTheReceiptFolder(): void {
		$this->useExistingReceiptFolder();
		$receipt = $this->fileIn(10);
		$receipt->expects($this->once())->method('delete');
		$otherFile = $this->fileIn(99);
		$otherFile->expects($this->never())->method('delete');
		$this->receiptFolder->method('getFirstNodeById')->willReturnMap([[42, $receipt], [43, $otherFile], [44, null]]);

		$this->files->delete('alice', [42, 43, 44]);
	}

	public function testDeletesReceiptsOlderThanOneDay(): void {
		$this->useExistingReceiptFolder();
		$stale = $this->createMock(File::class);
		$stale->method('getMTime')->willReturn(self::NOW - 25 * 60 * 60);
		$stale->expects($this->once())->method('delete');
		$recent = $this->createMock(File::class);
		$recent->method('getMTime')->willReturn(self::NOW - 60);
		$recent->expects($this->never())->method('delete');
		$this->receiptFolder->method('getDirectoryListing')->willReturn([$stale, $recent]);

		$this->files->deleteStale('alice');
	}

	private function useExistingReceiptFolder(): void {
		$this->userFolder->method('nodeExists')->willReturn(true);
		$this->userFolder->method('get')->willReturn($this->receiptFolder);
	}

	private function fileIn(int $parentId): File&MockObject {
		$parent = $this->createMock(Folder::class);
		$parent->method('getId')->willReturn($parentId);
		$file = $this->createMock(File::class);
		$file->method('getParent')->willReturn($parent);
		return $file;
	}
}
