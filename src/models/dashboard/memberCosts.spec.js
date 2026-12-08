import { describe, expect, it } from 'vitest'
import { fixedCostsPerMember, SHARED_KEY, variableCostsPerMember } from './memberCosts.js'

const members = [{ id: 1, displayName: 'Alice' }, { id: 2, displayName: 'Bob' }]

describe('member costs', () => {
	it('converts fixed expenses to months per member and keeps shared entries apart, ignoring income', () => {
		const entries = [
			{ memberId: 1, type: 'monthly_expense', amountCents: 1000 },
			{ memberId: 1, type: 'yearly_expense', amountCents: 1200 },
			{ memberId: 1, type: 'income', amountCents: 300000 },
			{ memberId: null, type: 'quarterly_expense', amountCents: 3000 },
		]

		expect(fixedCostsPerMember(entries, members)).toEqual([
			{ key: 'member:1', memberId: 1, cents: 1100 },
			{ key: 'member:2', memberId: 2, cents: 0 },
			{ key: SHARED_KEY, memberId: null, cents: 1000 },
		])
	})

	it('assigns variable expenses by share to the month they happened in', () => {
		const expenses = [
			{ date: '2026-11-03', amountCents: 1001, splitMode: 'equal', shares: [{ memberId: 1 }, { memberId: 2 }] },
			{ date: '2026-12-01', amountCents: 2000, splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 2500 }, { memberId: 2, basisPoints: 7500 }] },
			{ date: '2026-06-30', amountCents: 9999, splitMode: 'equal', shares: [{ memberId: 1 }] },
		]

		expect(variableCostsPerMember(expenses, members, ['2026-11', '2026-12'])).toEqual([
			{ key: 'member:1', memberId: 1, centsPerMonth: [501, 500] },
			{ key: 'member:2', memberId: 2, centsPerMonth: [500, 1500] },
		])
	})
})
