<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCA\HouseholdAccountBook\Service\FixedEntryDetails;
use OCA\HouseholdAccountBook\Service\FixedEntryInputParser;
use OCA\HouseholdAccountBook\Service\FixedEntryService;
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
 * @psalm-import-type HouseholdAccountBookFixedEntry from ResponseDefinitions
 */
class FixedEntryOcsController extends OCSController {
	use RunsOcsActions;

	public function __construct(
		IRequest $request,
		private FixedEntryService $fixedEntryService,
		private FixedEntryInputParser $inputParser,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * List the fixed income and expenses of a household account book
	 *
	 * @param int $projectId ID of the household account book
	 * @return DataResponse<Http::STATUS_OK, list<HouseholdAccountBookFixedEntry>, array{}>
	 * @throws OCSNotFoundException Household account book not found or current user is no member
	 *
	 * 200: Fixed entries returned
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/api/v1/projects/{projectId}/fixed-entries')]
	public function index(int $projectId): DataResponse {
		$entries = $this->run(fn () => $this->fixedEntryService->findAll($projectId, $this->currentUserId()));
		return new DataResponse(array_map(static fn (FixedEntryDetails $entry): array => $entry->jsonSerialize(), $entries));
	}

	/**
	 * Create a fixed income or expense
	 *
	 * Members other than the admin can only create entries they pay or receive themselves.
	 * Expenses are shared like variable expenses, income is not shared.
	 *
	 * @param int $projectId ID of the household account book
	 * @param string $title Title of the entry
	 * @param int $amountCents Amount in cents, greater than zero
	 * @param string $type One of "income", "monthly_expense", "quarterly_expense", "yearly_expense"
	 * @param ?int $payerMemberId Member who pays the expense or receives the income, or null for the whole household
	 * @param ?int $categoryId Category of the entry, or null for none
	 * @param ?string $splitMode Expenses only: "equal" to split evenly or "percentage" to split by basisPoints; ignored for income
	 * @param list<array{memberId: int, basisPoints?: int}> $shares Expenses only: members who share the expense; basisPoints (10000 = 100 %) only for split mode "percentage", adding up to 10000
	 * @return DataResponse<Http::STATUS_CREATED, HouseholdAccountBookFixedEntry, array{}>
	 * @throws OCSBadRequestException Entry data is invalid
	 * @throws OCSForbiddenException Current user may not create this entry
	 * @throws OCSNotFoundException Household account book not found or current user is no member
	 *
	 * 201: Fixed entry created
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/api/v1/projects/{projectId}/fixed-entries')]
	public function create(int $projectId, string $title = '', int $amountCents = 0, string $type = '', ?int $payerMemberId = null, ?int $categoryId = null, ?string $splitMode = null, array $shares = []): DataResponse {
		$entry = $this->run(function () use ($projectId, $title, $amountCents, $type, $payerMemberId, $categoryId, $splitMode, $shares) {
			$input = $this->inputParser->parse($title, $amountCents, $type, $payerMemberId, $categoryId, $splitMode, $shares);
			return $this->fixedEntryService->create($projectId, $this->currentUserId(), $input);
		});
		return new DataResponse($entry->jsonSerialize(), Http::STATUS_CREATED);
	}

	/**
	 * Change a fixed income or expense
	 *
	 * Members other than the admin can only change entries they pay or receive themselves.
	 *
	 * @param int $projectId ID of the household account book
	 * @param int $entryId ID of the entry
	 * @param string $title Title of the entry
	 * @param int $amountCents Amount in cents, greater than zero
	 * @param string $type One of "income", "monthly_expense", "quarterly_expense", "yearly_expense"
	 * @param ?int $payerMemberId Member who pays the expense or receives the income, or null for the whole household
	 * @param ?int $categoryId Category of the entry, or null for none
	 * @param ?string $splitMode Expenses only: "equal" to split evenly or "percentage" to split by basisPoints; ignored for income
	 * @param list<array{memberId: int, basisPoints?: int}> $shares Expenses only: members who share the expense; basisPoints (10000 = 100 %) only for split mode "percentage", adding up to 10000
	 * @return DataResponse<Http::STATUS_OK, HouseholdAccountBookFixedEntry, array{}>
	 * @throws OCSBadRequestException Entry data is invalid
	 * @throws OCSForbiddenException Current user may not change this entry
	 * @throws OCSNotFoundException Household account book or entry not found
	 *
	 * 200: Fixed entry changed
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'PUT', url: '/api/v1/projects/{projectId}/fixed-entries/{entryId}')]
	public function update(int $projectId, int $entryId, string $title = '', int $amountCents = 0, string $type = '', ?int $payerMemberId = null, ?int $categoryId = null, ?string $splitMode = null, array $shares = []): DataResponse {
		$entry = $this->run(function () use ($projectId, $entryId, $title, $amountCents, $type, $payerMemberId, $categoryId, $splitMode, $shares) {
			$input = $this->inputParser->parse($title, $amountCents, $type, $payerMemberId, $categoryId, $splitMode, $shares);
			return $this->fixedEntryService->update($projectId, $entryId, $this->currentUserId(), $input);
		});
		return new DataResponse($entry->jsonSerialize());
	}

	/**
	 * Delete a fixed income or expense
	 *
	 * @param int $projectId ID of the household account book
	 * @param int $entryId ID of the entry
	 * @return DataResponse<Http::STATUS_OK, HouseholdAccountBookFixedEntry, array{}>
	 * @throws OCSForbiddenException Current user may not delete this entry
	 * @throws OCSNotFoundException Household account book or entry not found
	 *
	 * 200: Fixed entry deleted
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'DELETE', url: '/api/v1/projects/{projectId}/fixed-entries/{entryId}')]
	public function destroy(int $projectId, int $entryId): DataResponse {
		$entry = $this->run(fn () => $this->fixedEntryService->delete($projectId, $entryId, $this->currentUserId()));
		return new DataResponse($entry->jsonSerialize());
	}
}
