<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

use JsonSerializable;
use OCA\HouseholdAccountBook\ResponseDefinitions;
use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * A member is either a Nextcloud user (userId set) or a custom member
 * known only by name (userId null) whose data the admin maintains.
 *
 * @method int getProjectId()
 * @method void setProjectId(int $projectId)
 * @method string|null getUserId()
 * @method void setUserId(?string $userId)
 * @method string getDisplayName()
 * @method void setDisplayName(string $displayName)
 * @method string getRole()
 * @method void setRole(string $role)
 *
 * @psalm-import-type HouseholdAccountBookMember from ResponseDefinitions
 */
class Member extends Entity implements JsonSerializable {
	protected int $projectId = 0;
	protected ?string $userId = null;
	protected string $displayName = '';
	protected string $role = '';

	public function __construct() {
		$this->addType('projectId', Types::INTEGER);
		$this->addType('userId', Types::STRING);
		$this->addType('displayName', Types::STRING);
		$this->addType('role', Types::STRING);
	}

	public static function create(?string $userId, string $displayName, MemberRole $role): self {
		$member = new self();
		$member->setUserId($userId);
		$member->setDisplayName($displayName);
		$member->setRole($role->value);
		return $member;
	}

	public function isAdmin(): bool {
		return $this->getRole() === MemberRole::Admin->value;
	}

	public function isCustomMember(): bool {
		return $this->getUserId() === null;
	}

	/**
	 * @return HouseholdAccountBookMember
	 */
	#[\Override]
	public function jsonSerialize(): array {
		return [
			'id' => $this->getId(),
			'userId' => $this->getUserId(),
			'displayName' => $this->getDisplayName(),
			'role' => $this->getRole(),
		];
	}
}
