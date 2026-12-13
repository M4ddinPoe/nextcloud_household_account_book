import { describe, expect, it } from 'vitest'
import { entriesWithPortion } from './fixedEntryFilter.js'

const shared = { id: 1, type: 'monthly_expense', amountCents: 1001, payerMemberId: 1, splitMode: 'equal', shares: [{ memberId: 1 }, { memberId: 2 }] }
const own = { id: 2, type: 'monthly_expense', amountCents: 500, payerMemberId: 1, splitMode: 'equal', shares: [{ memberId: 1 }] }
const income = { id: 3, type: 'income', amountCents: 3000, payerMemberId: 2, splitMode: null, shares: [] }

describe('entriesWithPortion', () => {
	it('keeps all entries with the full amount without filter', () => {
		expect(entriesWithPortion([shared, income], null).map((entry) => entry.portionCents)).toEqual([1001, 3000])
	})

	it('reduces shared entries to the part of the member and drops foreign ones', () => {
		const result = entriesWithPortion([shared, own, income], 2)
		expect(result.map((entry) => [entry.id, entry.portionCents])).toEqual([[1, 500], [3, 3000]])
	})
})
