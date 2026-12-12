import { ENTRY_TYPE_INCOME, EXPENSE_TYPES, monthsPerInterval } from './entryTypes.js'
import { portionsOf } from './fixedEntryPortions.js'

/**
 * Sums all entries of one type in whole cents first and converts the sum to a month once,
 * so rounding happens only once per type.
 *
 * @param {Array<{type: string, amountCents: number}>} entries fixed entries
 * @param {string} entryType one of the ENTRY_TYPE_* constants
 * @return {number} monthly share of all entries of this type, in whole cents
 */
export function monthlyCentsOfType(entries, entryType) {
	const sumCents = entries
		.filter((entry) => entry.type === entryType)
		.reduce((sum, entry) => sum + entry.amountCents, 0)
	return Math.round(sumCents / monthsPerInterval(entryType))
}

/**
 * @param {Array<{type: string, amountCents: number}>} entries fixed entries
 * @return {{incomeCents: number, expenseCents: number, balanceCents: number}} monthly totals in whole cents
 */
export function monthlyTotals(entries) {
	const incomeCents = monthlyCentsOfType(entries, ENTRY_TYPE_INCOME)
	const expenseCents = EXPENSE_TYPES.reduce((sum, entryType) => sum + monthlyCentsOfType(entries, entryType), 0)
	return { incomeCents, expenseCents, balanceCents: incomeCents - expenseCents }
}

/**
 * Monthly totals per member, expenses by their shares, plus one row for entries of the whole household.
 *
 * @param {Array<object>} entries fixed entries from the API
 * @param {Array<{id: number, displayName: string}>} members members of the household account book
 * @param {string} sharedName label of the row for entries of the whole household
 */
export function monthlyTotalsPerMember(entries, members, sharedName) {
	const rows = members.map((member) => ({
		key: `member:${member.id}`,
		name: member.displayName,
		...monthlyTotals(portionsOf(entries, member.id)),
	}))
	rows.push({ key: 'shared', name: sharedName, ...monthlyTotals(portionsOf(entries, null)) })
	return rows
}
