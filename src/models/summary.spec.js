import { describe, expect, it } from 'vitest'
import { monthlyCentsOfType, monthlyTotals, monthlyTotalsPerMember } from './summary.js'

const bothEqually = [{ memberId: 1, basisPoints: null }, { memberId: 2, basisPoints: null }]
const entries = [
	{ type: 'income', amountCents: 300000, payerMemberId: 1, splitMode: null, shares: [] },
	{ type: 'income', amountCents: 100000, payerMemberId: 2, splitMode: null, shares: [] },
	{ type: 'monthly_expense', amountCents: 120000, payerMemberId: 1, splitMode: 'equal', shares: bothEqually },
	{ type: 'quarterly_expense', amountCents: 30000, payerMemberId: 1, splitMode: 'equal', shares: [{ memberId: 1, basisPoints: null }] },
	{ type: 'yearly_expense', amountCents: 120000, payerMemberId: 2, splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 2500 }, { memberId: 2, basisPoints: 7500 }] },
]
const members = [{ id: 1, displayName: 'Alice' }, { id: 2, displayName: 'Bob' }]

describe('summary', () => {
	it('converts quarterly and yearly amounts to months', () => {
		expect(monthlyCentsOfType([{ type: 'quarterly_expense', amountCents: 30000 }], 'quarterly_expense')).toBe(10000)
		expect(monthlyCentsOfType([{ type: 'yearly_expense', amountCents: 120000 }], 'yearly_expense')).toBe(10000)
		expect(monthlyCentsOfType([{ type: 'monthly_expense', amountCents: 5000 }], 'monthly_expense')).toBe(5000)
	})

	it('sums monthly income, expenses and balance', () => {
		expect(monthlyTotals(entries)).toEqual({ incomeCents: 400000, expenseCents: 140000, balanceCents: 260000 })
	})

	it('sums the monthly share of one entry type', () => {
		expect(monthlyCentsOfType(entries, 'yearly_expense')).toBe(10000)
	})

	it('rounds to whole cents once per entry type', () => {
		const yearlyEntries = [{ type: 'yearly_expense', amountCents: 1000 }, { type: 'yearly_expense', amountCents: 1000 }]

		expect(monthlyCentsOfType(yearlyEntries, 'yearly_expense')).toBe(167)
	})

	it('reports a negative balance', () => {
		expect(monthlyTotals([{ type: 'monthly_expense', amountCents: 500 }]).balanceCents).toBe(-500)
	})

	it('sums income per receiving member and expenses by their shares', () => {
		expect(monthlyTotalsPerMember(entries, members, 'Shared')).toEqual([
			{ key: 'member:1', name: 'Alice', incomeCents: 300000, expenseCents: 72500, balanceCents: 227500 },
			{ key: 'member:2', name: 'Bob', incomeCents: 100000, expenseCents: 67500, balanceCents: 32500 },
			{ key: 'shared', name: 'Shared', incomeCents: 0, expenseCents: 0, balanceCents: 0 },
		])
	})

	it('rounds the shares of a member once per entry type', () => {
		const yearlyForBoth = [
			{ type: 'yearly_expense', amountCents: 1001, payerMemberId: 1, splitMode: 'equal', shares: bothEqually },
			{ type: 'yearly_expense', amountCents: 1001, payerMemberId: 1, splitMode: 'equal', shares: bothEqually },
		]

		expect(monthlyTotalsPerMember(yearlyForBoth, members, 'Shared').map((row) => row.expenseCents)).toEqual([84, 83, 0])
	})

	it('keeps income and expenses without member or shares in the row of the whole household', () => {
		const householdEntries = [
			{ type: 'income', amountCents: 25000, payerMemberId: null, splitMode: null, shares: [] },
			{ type: 'monthly_expense', amountCents: 4000, payerMemberId: null, splitMode: 'equal', shares: [] },
		]

		expect(monthlyTotalsPerMember(householdEntries, members, 'Shared')[2]).toEqual({ key: 'shared', name: 'Shared', incomeCents: 25000, expenseCents: 4000, balanceCents: 21000 })
	})
})
