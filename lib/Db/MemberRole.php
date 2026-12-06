<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

enum MemberRole: string {
	case Admin = 'admin';
	case Member = 'member';
}
