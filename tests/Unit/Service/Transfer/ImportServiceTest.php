<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Service\Transfer;

use OCA\HouseholdAccountBook\Db\MemberMapper;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\InvalidTransferException;
use OCA\HouseholdAccountBook\Service\ProjectAccess;
use OCA\HouseholdAccountBook\Service\Transfer\CospendCsvParser;
use OCA\HouseholdAccountBook\Service\Transfer\ExportFileParser;
use OCA\HouseholdAccountBook\Service\Transfer\ImportData;
use OCA\HouseholdAccountBook\Service\Transfer\ImportService;
use OCA\HouseholdAccountBook\Service\Transfer\ImportSummary;
use OCA\HouseholdAccountBook\Service\Transfer\ImportWriter;
use OCA\HouseholdAccountBook\Service\Transfer\UserFiles;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\TestMembers;
use OCP\IDBConnection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ImportServiceTest extends TestCase {
	use CreatesTranslatingL10n;

	private const PROJECT_ID = TestMembers::PROJECT_ID;

	private ExportFileParser&MockObject $exportFileParser;
	private CospendCsvParser&MockObject $cospendCsvParser;
	private ImportWriter&MockObject $writer;
	private UserFiles&MockObject $userFiles;
	private IDBConnection&MockObject $db;
	private ImportService $service;

	protected function setUp(): void {
		$memberMapper = $this->createMock(MemberMapper::class);
		$memberMapper->method('findMembership')->willReturnCallback(fn (int $projectId, string $userId) => $userId === 'alice' ? TestMembers::admin() : TestMembers::member());
		$l10n = $this->createTranslatingL10n();
		$this->exportFileParser = $this->createMock(ExportFileParser::class);
		$this->cospendCsvParser = $this->createMock(CospendCsvParser::class);
		$this->writer = $this->createMock(ImportWriter::class);
		$this->userFiles = $this->createMock(UserFiles::class);
		$this->db = $this->createMock(IDBConnection::class);
		$this->service = new ImportService(new ProjectAccess($memberMapper, $l10n), $this->exportFileParser, $this->cospendCsvParser, $this->writer, $this->userFiles, $this->db, $l10n);
	}

	public function testImportsCospendFilesInOneTransaction(): void {
		$data = new ImportData([], [], [], []);
		$this->cospendCsvParser->method('parse')->with('csv')->willReturn($data);
		$this->writer->expects($this->once())->method('write')->with(self::PROJECT_ID, 'alice', $data)->willReturn(new ImportSummary());
		$this->db->expects($this->once())->method('beginTransaction');
		$this->db->expects($this->once())->method('commit');

		$this->service->import(self::PROJECT_ID, 'alice', 'cospend', 'csv');
	}

	public function testAddsNothingWhenAnEntryIsRejected(): void {
		$this->exportFileParser->method('parse')->willReturn(new ImportData([], [], [], []));
		$this->writer->method('write')->willThrowException(new InvalidTransferException('rejected'));
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');
		$this->expectException(InvalidTransferException::class);

		$this->service->import(self::PROJECT_ID, 'alice', 'household_account_book', '{}');
	}

	public function testRejectsUnknownFormats(): void {
		$this->expectException(InvalidTransferException::class);
		$this->expectExceptionMessage('Unknown import format: excel');

		$this->service->import(self::PROJECT_ID, 'alice', 'excel', '');
	}

	public function testOnlyTheAdminMayImportAndNoFileIsReadBefore(): void {
		$this->userFiles->expects($this->never())->method('read');
		$this->expectException(AccessDeniedException::class);

		$this->service->importFromFiles(self::PROJECT_ID, 'bob', 'cospend', '/cospend.csv');
	}

	public function testReadsFilesFromTheNextcloudFilesOfTheUser(): void {
		$this->userFiles->method('read')->with('alice', '/cospend.csv')->willReturn('csv');
		$this->cospendCsvParser->expects($this->once())->method('parse')->with('csv')->willReturn(new ImportData([], [], [], []));
		$this->writer->method('write')->willReturn(new ImportSummary());

		$this->service->importFromFiles(self::PROJECT_ID, 'alice', 'cospend', '/cospend.csv');
	}
}
