import { describe, expect, it } from 'vitest'
import { monthlyCentsOfType, monthlyTotals, monthlyTotalsPerMember } from './summary.js'

const entries = [
	{ type: 'income', amountCents: 300000, memberId: 1 },
	{ type: 'income', amountCents: 100000, memberId: 2 },
	{ type: 'monthly_expense', amountCents: 120000, memberId: null },
	{ type: 'quarterly_expense', amountCents: 30000, memberId: 1 },
	{ type: 'yearly_expense', amountCents: 120000, memberId: 2 },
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

	it('sums per member and adds a row for shared entries', () => {
		expect(monthlyTotalsPerMember(entries, members, 'Shared')).toEqual([
			{ key: 'member:1', name: 'Alice', incomeCents: 300000, expenseCents: 10000, balanceCents: 290000 },
			{ key: 'member:2', name: 'Bob', incomeCents: 100000, expenseCents: 10000, balanceCents: 90000 },
			{ key: 'shared', name: 'Shared', incomeCents: 0, expenseCents: 120000, balanceCents: -120000 },
		])
	})
})
