export const ENTRY_TYPE_INCOME = 'income'
export const ENTRY_TYPE_MONTHLY_EXPENSE = 'monthly_expense'
export const ENTRY_TYPE_QUARTERLY_EXPENSE = 'quarterly_expense'
export const ENTRY_TYPE_YEARLY_EXPENSE = 'yearly_expense'

export const EXPENSE_TYPES = [ENTRY_TYPE_MONTHLY_EXPENSE, ENTRY_TYPE_QUARTERLY_EXPENSE, ENTRY_TYPE_YEARLY_EXPENSE]

const MONTHS_PER_INTERVAL = {
	[ENTRY_TYPE_INCOME]: 1,
	[ENTRY_TYPE_MONTHLY_EXPENSE]: 1,
	[ENTRY_TYPE_QUARTERLY_EXPENSE]: 3,
	[ENTRY_TYPE_YEARLY_EXPENSE]: 12,
}

/**
 * @param {string} entryType one of the ENTRY_TYPE_* constants
 * @return {number} how many months one amount of this type covers
 */
export function monthsPerInterval(entryType) {
	return MONTHS_PER_INTERVAL[entryType]
}

/**
 * @param {string} entryType one of the ENTRY_TYPE_* constants
 */
export function isIncome(entryType) {
	return entryType === ENTRY_TYPE_INCOME
}
