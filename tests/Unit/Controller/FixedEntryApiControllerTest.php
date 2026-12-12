<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\FixedEntryApiController;
use OCA\HouseholdAccountBook\Db\ExpenseSplitMode;
use OCA\HouseholdAccountBook\Db\FixedEntry;
use OCA\HouseholdAccountBook\Db\FixedEntryType;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\ExpenseShareInput;
use OCA\HouseholdAccountBook\Service\FixedEntryDetails;
use OCA\HouseholdAccountBook\Service\FixedEntryInput;
use OCA\HouseholdAccountBook\Service\FixedEntryInputParser;
use OCA\HouseholdAccountBook\Service\FixedEntryService;
use OCA\HouseholdAccountBook\Service\ShareInputParser;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FixedEntryApiControllerTest extends TestCase {
	use CreatesTranslatingL10n;

	private FixedEntryService&MockObject $fixedEntryService;
	private FixedEntryApiController $controller;

	protected function setUp(): void {
		$this->fixedEntryService = $this->createMock(FixedEntryService::class);
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);
		$this->controller = new FixedEntryApiController($this->createMock(IRequest::class), $this->fixedEntryService, new FixedEntryInputParser(new ShareInputParser($this->createTranslatingL10n()), $this->createTranslatingL10n()), $userSession);
	}

	public function testCreatePassesParsedInputToService(): void {
		$details = new FixedEntryDetails(new FixedEntry(), []);
		$this->fixedEntryService->expects($this->once())
			->method('create')
			->with(5, 'alice', new FixedEntryInput('Rent', 95000, FixedEntryType::MonthlyExpense, 1, 3, ExpenseSplitMode::Equal, [new ExpenseShareInput(1), new ExpenseShareInput(2)]))
			->willReturn($details);

		$response = $this->controller->create(5, 'Rent', 95000, 'monthly_expense', 1, 3, 'equal', [['memberId' => 1], ['memberId' => 2]]);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($details, $response->getData());
	}

	public function testCreateReturnsBadRequestForUnknownType(): void {
		$response = $this->controller->create(5, 'Rent', 95000, 'weekly', null);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['message' => 'Unknown entry type: weekly'], $response->getData());
	}

	public function testIndexReturnsNotFoundForNonMembers(): void {
		$this->fixedEntryService->method('findAll')->willThrowException(new NotFoundException('The household account book does not exist.'));

		$response = $this->controller->index(5);

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}

	public function testDestroyReturnsForbiddenWithoutPermission(): void {
		$this->fixedEntryService->method('delete')->willThrowException(new AccessDeniedException('You can only edit your own entries.'));

		$response = $this->controller->destroy(5, 10);

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['message' => 'You can only edit your own entries.'], $response->getData());
	}
}
