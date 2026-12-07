<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use Closure;
use OCA\HouseholdAccountBook\Exception\AccessDeniedException;
use OCA\HouseholdAccountBook\Exception\InvalidInputException;
use OCA\HouseholdAccountBook\Exception\NotFoundException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IUserSession;

/**
 * Runs a controller action and turns the app's exceptions into JSON error responses.
 *
 * @property IUserSession $userSession
 */
trait RespondsWithJson {
	/**
	 * @param Http::STATUS_* $successStatus
	 */
	private function respond(Closure $action, int $successStatus = Http::STATUS_OK): JSONResponse {
		try {
			return new JSONResponse($action(), $successStatus);
		} catch (NotFoundException $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_NOT_FOUND);
		} catch (AccessDeniedException $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_FORBIDDEN);
		} catch (InvalidInputException $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}

	private function currentUserId(): string {
		return $this->userSession->getUser()?->getUID() ?? '';
	}
}
