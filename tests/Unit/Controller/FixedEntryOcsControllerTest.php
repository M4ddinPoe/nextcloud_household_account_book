<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\FixedEntryOcsController;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\FixedEntryDetails;
use OCA\HouseholdAccountBook\Service\FixedEntryInput;
use OCA\HouseholdAccountBook\Service\FixedEntryInputParser;
use OCA\HouseholdAccountBook\Service\FixedEntryService;
use OCA\HouseholdAccountBook\Service\ShareInputParser;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesUserSession;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FixedEntryOcsControllerTest extends TestCase {
	use CreatesTranslatingL10n;
	use CreatesUserSession;

	private FixedEntryService&MockObject $fixedEntryService;
	private FixedEntryOcsController $controller;

	protected function setUp(): void {
		$this->fixedEntryService = $this->createMock(FixedEntryService::class);
		$this->controller = new FixedEntryOcsController(
			$this->createMock(IRequest::class),
			$this->fixedEntryService,
			new FixedEntryInputParser(new ShareInputParser($this->createTranslatingL10n()), $this->createTranslatingL10n()),
			$this->createUserSessionFor('alice'),
		);
	}

	public function testCreatePassesParsedInputAndReturnsCreated(): void {
		$entry = new FixedEntry();
		$entry->setTitle('Rent');
		$details = new FixedEntryDetails($entry, []);
		$this->fixedEntryService->expects($this->once())
			->method('create')
			->with(5, 'alice', new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, 1, 3, ExpenseSplitMode::Equal, [new ExpenseShareInput(1), new ExpenseShareInput(2)]))
			->willReturn($details);

		$response = $this->controller->create(5, 'Rent', 95000, 'monthly_expense', 1, 3, 'equal', [['memberId' => 1], ['memberId' => 2]]);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame('Rent', $response->getData()['title']);
	}

	public function testCreateThrowsBadRequestForUnknownType(): void {
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Unknown entry type: weekly');

		$this->controller->create(5, 'Rent', 95000, 'weekly', null);
	}

	public function testUpdateThrowsForbiddenForForeignEntry(): void {
		$this->fixedEntryService->method('update')->willThrowException(new AccessDeniedException('You can only edit your own entries.'));

		$this->expectException(OCSForbiddenException::class);

		$this->controller->update(5, 10, 'Rent', 95000, 'monthly_expense', 2, null, 'equal', [['memberId' => 2]]);
	}
}
