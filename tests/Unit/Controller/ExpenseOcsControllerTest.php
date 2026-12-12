<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Controller;

use DateTimeImmutable;
use OCA\HouseholdAccountBook\Controller\ExpenseOcsController;
use OCA\HouseholdAccountBook\Db\Expense;
use OCA\HouseholdAccountBook\Db\ExpenseShare;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCA\HouseholdAccountBook\Service\ExpenseDetails;
use OCA\HouseholdAccountBook\Service\ExpenseInput;
use OCA\HouseholdAccountBook\Service\ExpenseInputParser;
use OCA\HouseholdAccountBook\Service\ExpenseService;
use OCA\HouseholdAccountBook\Service\ShareInputParser;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesTranslatingL10n;
use OCA\HouseholdAccountBook\Tests\Unit\Support\CreatesUserSession;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSNotFoundException;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ExpenseOcsControllerTest extends TestCase {
	use CreatesTranslatingL10n;
	use CreatesUserSession;

	private ExpenseService&MockObject $expenseService;
	private ExpenseOcsController $controller;

	protected function setUp(): void {
		$this->expenseService = $this->createMock(ExpenseService::class);
		$this->controller = new ExpenseOcsController(
			$this->createMock(IRequest::class),
			$this->expenseService,
			new ExpenseInputParser(new ShareInputParser($this->createTranslatingL10n()), $this->createTranslatingL10n()),
			$this->createUserSessionFor('alice'),
		);
	}

	public function testIndexReturnsExpensesWithSharesAsArrays(): void {
		$this->expenseService->method('findAll')->with(5, 'alice')->willReturn([$this->pizzaExpense()]);

		$response = $this->controller->index(5);

		$this->assertSame([[
			'id' => 10,
			'title' => 'Pizza',
			'amountCents' => 3000,
			'categoryId' => null,
			'date' => '2026-12-07',
			'payerMemberId' => 1,
			'splitMode' => 'equal',
			'shares' => [['memberId' => 2, 'basisPoints' => null]],
		]], $response->getData());
	}

	public function testCreatePassesParsedInputAndReturnsCreated(): void {
		$this->expenseService->expects($this->once())
			->method('create')
			->with(5, 'alice', $this->callback(fn (ExpenseInput $input) => $input->title === 'Pizza' && $input->shares[1]->memberId === 2))
			->willReturn($this->pizzaExpense());

		$response = $this->controller->create(5, 'Pizza', 3000, null, '2026-12-07', 1, 'equal', [['memberId' => 1], ['memberId' => 2]]);

		$this->assertSame(Http::STATUS_CREATED, $response->getStatus());
		$this->assertSame(10, $response->getData()['id']);
	}

	public function testCreateThrowsBadRequestForInvalidDate(): void {
		$this->expectException(OCSBadRequestException::class);
		$this->expectExceptionMessage('Please enter a valid date.');

		$this->controller->create(5, 'Pizza', 3000, null, 'yesterday', 1, 'equal', [['memberId' => 1]]);
	}

	public function testDestroyThrowsNotFoundForUnknownExpense(): void {
		$this->expenseService->method('delete')->willThrowException(new NotFoundException('The expense does not exist.'));

		$this->expectException(OCSNotFoundException::class);

		$this->controller->destroy(5, 99);
	}

	private function pizzaExpense(): ExpenseDetails {
		$expense = new Expense();
		$expense->setId(10);
		$expense->setTitle('Pizza');
		$expense->setAmountCents(3000);
		$expense->setExpenseDate(new DateTimeImmutable('2026-12-07'));
		$expense->setPayerMemberId(1);
		$expense->setSplitMode('equal');
		return new ExpenseDetails($expense, [ExpenseShare::create(5, 10, 2, null)]);
	}
}
