<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCP\IUserSession;

/**
 * @property IUserSession $userSession
 */
trait ReadsCurrentUserId {
	private function currentUserId(): string {
		return $this->userSession->getUser()?->getUID() ?? '';
	}
}
