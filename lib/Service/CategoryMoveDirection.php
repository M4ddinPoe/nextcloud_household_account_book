<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service;

enum CategoryMoveDirection: string {
	case Up = 'up';
	case Down = 'down';

	public function offset(): int {
		return $this === self::Up ? -1 : 1;
	}
}
