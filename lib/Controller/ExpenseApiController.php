<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\Service\ExpenseInputParser;
use OCA\HouseholdAccountBook\Service\ExpenseService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class ExpenseApiController extends Controller {
	use RespondsWithJson;

	private const EXPENSES_URL = '/api/projects/{projectId}/expenses';
	private const EXPENSE_URL = '/api/projects/{projectId}/expenses/{expenseId}';

	public function __construct(
		IRequest $request,
		private ExpenseService $expenseService,
		private ExpenseInputParser $inputParser,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: self::EXPENSES_URL)]
	public function index(int $projectId): JSONResponse {
		return $this->respond(fn () => $this->expenseService->findAll($projectId, $this->currentUserId()));
	}

	/**
	 * @param array<array-key, mixed> $shares list of {memberId, basisPoints}
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: self::EXPENSES_URL)]
	public function create(int $projectId, string $title = '', int $amountCents = 0, ?int $categoryId = null, string $date = '', int $payerMemberId = 0, string $splitMode = '', array $shares = []): JSONResponse {
		return $this->respond(function () use ($projectId, $title, $amountCents, $categoryId, $date, $payerMemberId, $splitMode, $shares) {
			$input = $this->inputParser->parse($title, $amountCents, $categoryId, $date, $payerMemberId, $splitMode, $shares);
			return $this->expenseService->create($projectId, $this->currentUserId(), $input);
		}, Http::STATUS_CREATED);
	}

	/**
	 * @param array<array-key, mixed> $shares list of {memberId, basisPoints}
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: self::EXPENSE_URL)]
	public function update(int $projectId, int $expenseId, string $title = '', int $amountCents = 0, ?int $categoryId = null, string $date = '', int $payerMemberId = 0, string $splitMode = '', array $shares = []): JSONResponse {
		return $this->respond(function () use ($projectId, $expenseId, $title, $amountCents, $categoryId, $date, $payerMemberId, $splitMode, $shares) {
			$input = $this->inputParser->parse($title, $amountCents, $categoryId, $date, $payerMemberId, $splitMode, $shares);
			return $this->expenseService->update($projectId, $expenseId, $this->currentUserId(), $input);
		});
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: self::EXPENSE_URL)]
	public function destroy(int $projectId, int $expenseId): JSONResponse {
		return $this->respond(fn () => $this->expenseService->delete($projectId, $expenseId, $this->currentUserId()));
	}
}
