import { shareCentsOf } from '../expenseShares.js'
import { monthlyTotals } from '../summary.js'
import { monthOf } from './months.js'

export const SHARED_KEY = 'shared'

/**
 * @param {number} memberId member of the household account book
 * @return {string} key of the member in the cost rows
 */
export function memberKey(memberId) {
	return `member:${memberId}`
}

/**
 * Current monthly fixed expenses per member plus one row for entries shared by the whole household.
 * Fixed entries have no history, so every month shows today's amounts.
 *
 * @param {Array<{memberId: number|null, type: string, amountCents: number}>} entries fixed entries
 * @param {Array<{id: number}>} members members of the household account book
 * @return {Array<{key: string, memberId: number|null, cents: number}>} rows in member order, the shared row last
 */
export function fixedCostsPerMember(entries, members) {
	const rows = members.map((member) => ({
		key: memberKey(member.id),
		memberId: member.id,
		cents: monthlyTotals(entries.filter((entry) => entry.memberId === member.id)).expenseCents,
	}))
	rows.push({ key: SHARED_KEY, memberId: null, cents: monthlyTotals(entries.filter((entry) => entry.memberId === null)).expenseCents })
	return rows
}

/**
 * What every member bears of the variable expenses in each month, according to their share.
 *
 * @param {Array<object>} expenses expenses from the API
 * @param {Array<{id: number}>} members members of the household account book
 * @param {Array<string>} months months as "YYYY-MM", oldest first
 * @return {Array<{key: string, memberId: number, centsPerMonth: Array<number>}>} one row per member, values in month order
 */
export function variableCostsPerMember(expenses, members, months) {
	const rows = members.map((member) => ({ key: memberKey(member.id), memberId: member.id, centsPerMonth: months.map(() => 0) }))
	const rowByMemberId = new Map(rows.map((row) => [row.memberId, row]))
	for (const expense of expenses) {
		const monthIndex = months.indexOf(monthOf(expense.date))
		if (monthIndex === -1) {
			continue
		}
		for (const { memberId, cents } of shareCentsOf(expense)) {
			const row = rowByMemberId.get(memberId)
			if (row) {
				row.centsPerMonth[monthIndex] += cents
			}
		}
	}
	return rows
}
