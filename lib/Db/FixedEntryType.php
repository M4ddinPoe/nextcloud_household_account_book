<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Db;

enum FixedEntryType: string {
	case Income = 'income';
	case MonthlyExpense = 'monthly_expense';
	case QuarterlyExpense = 'quarterly_expense';
	case YearlyExpense = 'yearly_expense';
}
