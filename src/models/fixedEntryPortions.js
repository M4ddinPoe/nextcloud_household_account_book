import { isIncome } from './entryTypes.js'
import { shareCentsOf } from './expenseShares.js'

/**
 * @param {{type: string, amountCents: number, payerMemberId: number|null, splitMode: string|null, shares: Array}} entry fixed entry from the API
 * @param {number|null} memberId member, null for the whole household
 * @return {number} cents of the entry the member receives (income) or bears (expense)
 */
export function portionCents(entry, memberId) {
	if (isIncome(entry.type)) {
		return entry.payerMemberId === memberId ? entry.amountCents : 0
	}
	if (entry.shares.length === 0) {
		return memberId === null ? entry.amountCents : 0
	}
	return shareCentsOf(entry).find((share) => share.memberId === memberId)?.cents ?? 0
}

/**
 * The part of every fixed entry that belongs to one member: income goes to the member who receives it,
 * expenses are divided by their shares. Entries without member or shares belong to the whole household.
 * Amounts stay per interval, so monthlyTotals still rounds only once per type.
 *
 * @param {Array<object>} entries fixed entries from the API
 * @param {number|null} memberId member, null for the whole household
 * @return {Array<{type: string, amountCents: number}>} entries with the member's part as amount
 */
export function portionsOf(entries, memberId) {
	return entries.map((entry) => ({ type: entry.type, amountCents: portionCents(entry, memberId) }))
}
