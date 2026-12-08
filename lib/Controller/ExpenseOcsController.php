<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCA\HouseholdAccountBook\Service\ExpenseDetails;
use OCA\HouseholdAccountBook\Service\ExpenseInputParser;
use OCA\HouseholdAccountBook\Service\ExpenseService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\AppFramework\OCS\OCSNotFoundException;
use OCP\AppFramework\OCSController;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * @psalm-import-type HouseholdAccountBookExpense from ResponseDefinitions
 */
class ExpenseOcsController extends OCSController {
	use RunsOcsActions;

	public function __construct(
		IRequest $request,
		private ExpenseService $expenseService,
		private ExpenseInputParser $inputParser,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * List the variable expenses of a household account book, newest first
	 *
	 * @param int $projectId ID of the household account book
	 * @return DataResponse<Http::STATUS_OK, list<HouseholdAccountBookExpense>, array{}>
	 * @throws OCSNotFoundException Household account book not found or current user is no member
	 *
	 * 200: Expenses returned
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/api/v1/projects/{projectId}/expenses')]
	public function index(int $projectId): DataResponse {
		$expenses = $this->run(fn () => $this->expenseService->findAll($projectId, $this->currentUserId()));
		return new DataResponse(array_map(static fn (ExpenseDetails $expense): array => $expense->jsonSerialize(), $expenses));
	}

	/**
	 * Create a variable expense
	 *
	 * Members other than the admin can only create expenses they paid themselves.
	 *
	 * @param int $projectId ID of the household account book
	 * @param string $title Title of the expense
	 * @param int $amountCents Amount in cents, greater than zero
	 * @param ?int $categoryId Category of the expense, or null for none
	 * @param string $date Date of the expense as YYYY-MM-DD
	 * @param int $payerMemberId Member who paid the expense
	 * @param string $splitMode "equal" to split evenly or "percentage" to split by basisPoints
	 * @param list<array{memberId: int, basisPoints?: int}> $shares Members who share the expense; basisPoints (10000 = 100 %) only for split mode "percentage", adding up to 10000
	 * @return DataResponse<Http::STATUS_CREATED, HouseholdAccountBookExpense, array{}>
	 * @throws OCSBadRequestException Expense data is invalid
	 * @throws OCSForbiddenException Current user may not create this expense
	 * @throws OCSNotFoundException Household account book not found or current user is no member
	 *
	 * 201: Expense created
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/api/v1/projects/{projectId}/expenses')]
	public function create(int $projectId, string $title = '', int $amountCents = 0, ?int $categoryId = null, string $date = '', int $payerMemberId = 0, string $splitMode = '', array $shares = []): DataResponse {
		$expense = $this->run(function () use ($projectId, $title, $amountCents, $categoryId, $date, $payerMemberId, $splitMode, $shares) {
			$input = $this->inputParser->parse($title, $amountCents, $categoryId, $date, $payerMemberId, $splitMode, $shares);
			return $this->expenseService->create($projectId, $this->currentUserId(), $input);
		});
		return new DataResponse($expense->jsonSerialize(), Http::STATUS_CREATED);
	}

	/**
	 * Change a variable expense
	 *
	 * Members other than the admin can only change expenses they paid themselves.
	 *
	 * @param int $projectId ID of the household account book
	 * @param int $expenseId ID of the expense
	 * @param string $title Title of the expense
	 * @param int $amountCents Amount in cents, greater than zero
	 * @param ?int $categoryId Category of the expense, or null for none
	 * @param string $date Date of the expense as YYYY-MM-DD
	 * @param int $payerMemberId Member who paid the expense
	 * @param string $splitMode "equal" to split evenly or "percentage" to split by basisPoints
	 * @param list<array{memberId: int, basisPoints?: int}> $shares Members who share the expense; basisPoints (10000 = 100 %) only for split mode "percentage", adding up to 10000
	 * @return DataResponse<Http::STATUS_OK, HouseholdAccountBookExpense, array{}>
	 * @throws OCSBadRequestException Expense data is invalid
	 * @throws OCSForbiddenException Current user may not change this expense
	 * @throws OCSNotFoundException Household account book or expense not found
	 *
	 * 200: Expense changed
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PUT', url: '/api/v1/projects/{projectId}/expenses/{expenseId}')]
	public function update(int $projectId, int $expenseId, string $title = '', int $amountCents = 0, ?int $categoryId = null, string $date = '', int $payerMemberId = 0, string $splitMode = '', array $shares = []): DataResponse {
		$expense = $this->run(function () use ($projectId, $expenseId, $title, $amountCents, $categoryId, $date, $payerMemberId, $splitMode, $shares) {
			$input = $this->inputParser->parse($title, $amountCents, $categoryId, $date, $payerMemberId, $splitMode, $shares);
			return $this->expenseService->update($projectId, $expenseId, $this->currentUserId(), $input);
		});
		return new DataResponse($expense->jsonSerialize());
	}

	/**
	 * Delete a variable expense
	 *
	 * @param int $projectId ID of the household account book
	 * @param int $expenseId ID of the expense
	 * @return DataResponse<Http::STATUS_OK, HouseholdAccountBookExpense, array{}>
	 * @throws OCSForbiddenException Current user may not delete this expense
	 * @throws OCSNotFoundException Household account book or expense not found
	 *
	 * 200: Expense deleted
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/api/v1/projects/{projectId}/expenses/{expenseId}')]
	public function destroy(int $projectId, int $expenseId): DataResponse {
		$expense = $this->run(fn () => $this->expenseService->delete($projectId, $expenseId, $this->currentUserId()));
		return new DataResponse($expense->jsonSerialize());
	}
}
