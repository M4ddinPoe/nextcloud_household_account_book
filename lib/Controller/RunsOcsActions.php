<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use Closure;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\InvalidInputException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\AppFramework\OCS\OCSNotFoundException;

/**
 * Runs an OCS controller action and turns the app's exceptions into OCS errors with the matching HTTP status.
 */
trait RunsOcsActions {
	use ReadsCurrentUserId;

	/**
	 * @template T
	 * @param Closure(): T $action
	 * @return T
	 * @throws OCSNotFoundException
	 * @throws OCSForbiddenException
	 * @throws OCSBadRequestException
	 */
	private function run(Closure $action): mixed {
		try {
			return $action();
		} catch (NotFoundException $exception) {
			throw new OCSNotFoundException($exception->getMessage(), $exception);
		} catch (AccessDeniedException $exception) {
			throw new OCSForbiddenException($exception->getMessage(), $exception);
		} catch (InvalidInputException $exception) {
			throw new OCSBadRequestException($exception->getMessage(), $exception);
		}
	}
}
