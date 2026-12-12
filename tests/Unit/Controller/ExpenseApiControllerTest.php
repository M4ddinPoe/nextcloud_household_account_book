<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use OCA\HouseholdAccountBook\Controller\ExpenseApiController;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseShare;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Service\ExpenseDetails;
use OCA\HouseholdAccountBook\Service\ExpenseInput;
use OCA\HouseholdAccountBook\Service\ExpenseInputParser;
use OCA\HouseholdAccountBook\Service\ExpenseService;
use OCA\HouseholdAccountBook\Service\ShareInputParser;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ExpenseApiControllerTest extends TestCase {
	use CreatesTranslatingL10n;

	private ExpenseService&MockObject $expenseService;
	private ExpenseApiController $controller;

	protected function setUp(): void {
		$this->expenseService = $this->createMock(ExpenseService::class);
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('alice');
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);
		$this->controller = new ExpenseApiController($this->createMock(IRequest::class), $this->expenseService, new ExpenseInputParser(new ShareInputParser($this->createTranslatingL10n()), $this->createTranslatingL10n()), $userSession);
	}

	public function testCreatePassesParsedInputToService(): void {
		$details = new ExpenseDetails(new Expense(), []);
		$this->expenseService->expects($this->once())
			->method('create')
			->with(5, 'alice', $this->callback(fn (ExpenseInput $input) => $input->title === 'Pizza' && $input->shares[1]->memberId === 2))
			->willReturn($details);

		$response = $this->controller->create(5, 'Pizza', 3000, null, '2026-12-07', 1, 'equal', [['memberId' => 1], ['memberId' => 2]]);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame($details, $response->getData());
	}

	public function testCreateReturnsBadRequestForInvalidDate(): void {
		$response = $this->controller->create(5, 'Pizza', 3000, null, 'yesterday', 1, 'equal', [['memberId' => 1]]);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['message' => 'Please enter a valid date.'], $response->getData());
	}

	public function testDestroyReturnsForbiddenWithoutPermission(): void {
		$this->expenseService->method('delete')->willThrowException(new AccessDeniedException('You can only edit your own entries.'));

		$response = $this->controller->destroy(5, 10);

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
	}

	public function testExpensesAreSerializedWithDateAndShares(): void {
		$expense = new Expense();
		$expense->setId(10);
		$expense->setTitle('Pizza');
		$expense->setAmountCents(3000);
		$expense->setExpenseDate(new \DateTimeImmutable('2026-12-07'));
		$expense->setPayerMemberId(1);
		$expense->setSplitMode('equal');
		$this->expenseService->method('findAll')->willReturn([new ExpenseDetails($expense, [ExpenseShare::create(5, 10, 2, null)])]);

		$json = json_encode($this->controller->index(5)->getData());

		$this->assertSame(
			'[{"id":10,"title":"Pizza","amountCents":3000,"categoryId":null,"date":"2026-12-07","payerMemberId":1,"splitMode":"equal","shares":[{"memberId":2,"basisPoints":null}]}]',
			$json,
		);
	}
}
