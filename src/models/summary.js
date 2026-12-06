import { ENTRY_TYPE_INCOME, EXPENSE_TYPES, monthsPerInterval } from './entryTypes.js'

/**
 * @param {{type: string, amountCents: number}} entry fixed entry
 * @return {number} share of the amount per month, rounded to whole cents
 */
export function monthlyCents(entry) {
	return Math.round(entry.amountCents / monthsPerInterval(entry.type))
}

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
 * Monthly totals per member plus one row for entries shared by the whole household.
 *
 * @param {Array<{memberId: number|null}>} entries fixed entries
 * @param {Array<{id: number, displayName: string}>} members members of the household account book
 * @param {string} sharedName label of the row for shared entries
 */
export function monthlyTotalsPerMember(entries, members, sharedName) {
	const rows = members.map((member) => ({
		key: `member:${member.id}`,
		name: member.displayName,
		...monthlyTotals(entries.filter((entry) => entry.memberId === member.id)),
	}))
	rows.push({ key: 'shared', name: sharedName, ...monthlyTotals(entries.filter((entry) => entry.memberId === null)) })
	return rows
}
