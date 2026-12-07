<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

/**
 * How the amount of an expense is divided among its participants.
 */
enum ExpenseSplitMode: string {
	case Equal = 'equal';
	case Percentage = 'percentage';
}
