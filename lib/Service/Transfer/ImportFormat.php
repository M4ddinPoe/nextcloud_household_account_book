<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Service\Transfer;

enum ImportFormat: string {
	case HouseholdAccountBook = 'household_account_book';
	case Cospend = 'cospend';
}
