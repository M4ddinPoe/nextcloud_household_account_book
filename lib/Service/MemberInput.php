<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

use OCA\HouseholdAccountBook\Exception\InvalidProjectException;

/**
 * A member as requested when creating a project: either a Nextcloud user id
 * or the name of a custom member.
 */
final class MemberInput {
	private const TYPE_USER = 'user';
	private const TYPE_CUSTOM = 'custom';

	private function __construct(
		public readonly ?string $userId,
		public readonly ?string $customName,
	) {
	}

	public static function forUser(string $userId): self {
		return new self($userId, null);
	}

	public static function forCustomMember(string $name): self {
		return new self(null, $name);
	}

	/**
	 * @param mixed $requestData expected shape: {type: 'user', userId: string} or {type: 'custom', displayName: string}
	 */
	public static function fromRequestData(mixed $requestData): self {
		if (!is_array($requestData)) {
			throw new InvalidProjectException('Invalid member data');
		}
		$type = $requestData['type'] ?? null;
		if ($type === self::TYPE_USER && is_string($requestData['userId'] ?? null)) {
			return self::forUser($requestData['userId']);
		}
		if ($type === self::TYPE_CUSTOM && is_string($requestData['displayName'] ?? null)) {
			return self::forCustomMember($requestData['displayName']);
		}
		throw new InvalidProjectException('Invalid member data');
	}

	public function isCustomMember(): bool {
		return $this->customName !== null;
	}
}
