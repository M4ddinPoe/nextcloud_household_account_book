<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Tests\Unit\Support;

use OCP\IUser;
use OCP\IUserSession;

trait CreatesUserSession {
	private function createUserSessionFor(string $userId): IUserSession {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn($userId);
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);
		return $userSession;
	}
}
