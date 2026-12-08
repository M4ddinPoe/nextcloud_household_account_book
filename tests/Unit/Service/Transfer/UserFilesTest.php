<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\Transfer\UserFiles;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException as FileNotFoundException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class UserFilesTest extends TestCase {
	use CreatesTranslatingL10n;

	private Folder&MockObject $userFolder;
	private UserFiles $userFiles;

	protected function setUp(): void {
		$this->userFolder = $this->createMock(Folder::class);
		$rootFolder = $this->createMock(IRootFolder::class);
		$rootFolder->method('getUserFolder')->with('alice')->willReturn($this->userFolder);
		$this->userFiles = new UserFiles($rootFolder, $this->createTranslatingL10n());
	}

	public function testReadsAFileOfTheUser(): void {
		$file = $this->createMock(File::class);
		$file->method('getContent')->willReturn('csv');
		$this->userFolder->method('get')->with('/Cospend/family.csv')->willReturn($file);

		$this->assertSame('csv', $this->userFiles->read('alice', '/Cospend/family.csv'));
	}

	public function testRejectsFoldersAndTooLargeFiles(): void {
		$file = $this->createMock(File::class);
		$file->method('getSize')->willReturn(21 * 1024 * 1024);
		$this->userFolder->method('get')->willReturnOnConsecutiveCalls($this->createMock(Folder::class), $file);

		$this->assertRejected('Please choose a file.', fn () => $this->userFiles->read('alice', '/Cospend'));
		$this->assertRejected('The file is too large.', fn () => $this->userFiles->read('alice', '/huge.csv'));
	}

	public function testReportsMissingFiles(): void {
		$this->userFolder->method('get')->willThrowException(new FileNotFoundException());
		$this->expectException(NotFoundException::class);

		$this->userFiles->read('alice', '/missing.csv');
	}

	public function testSavesUnderANewNameAndReturnsThePathInTheUserFiles(): void {
		$folder = $this->createMock(Folder::class);
		$folder->method('getNonExistingName')->with('Family 2026-12-08.json')->willReturn('Family 2026-12-08 (2).json');
		$savedFile = $this->createMock(File::class);
		$savedFile->method('getPath')->willReturn('/alice/files/Backups/Family 2026-12-08 (2).json');
		$folder->expects($this->once())->method('newFile')->with('Family 2026-12-08 (2).json', '{}')->willReturn($savedFile);
		$this->userFolder->method('get')->with('/Backups')->willReturn($folder);
		$this->userFolder->method('getRelativePath')->with('/alice/files/Backups/Family 2026-12-08 (2).json')->willReturn('/Backups/Family 2026-12-08 (2).json');

		$this->assertSame('/Backups/Family 2026-12-08 (2).json', $this->userFiles->saveNew('alice', '/Backups', 'Family 2026-12-08.json', '{}'));
	}

	private function assertRejected(string $expectedMessage, callable $action): void {
		try {
			$action();
			$this->fail('The file was not rejected.');
		} catch (InvalidTransferException $exception) {
			$this->assertSame($expectedMessage, $exception->getMessage());
		}
	}
}
