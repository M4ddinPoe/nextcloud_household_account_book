import { describe, expect, it } from 'vitest'
import { memberBalances, settlements } from './balances.js'

const members = [{ id: 1, displayName: 'Alice' }, { id: 2, displayName: 'Bob' }, { id: 3, displayName: 'Carol' }]

/**
 * @param {number} payerMemberId member who paid
 * @param {number} amountCents amount
 * @param {Array<number>} memberIds members who share it equally
 */
function equalExpense(payerMemberId, amountCents, memberIds) {
	return { payerMemberId, amountCents, splitMode: 'equal', shares: memberIds.map((memberId) => ({ memberId, basisPoints: null })) }
}

describe('memberBalances', () => {
	it('subtracts the own share from the paid amount', () => {
		const balances = memberBalances([equalExpense(1, 9000, [1, 2, 3])], members)

		expect(balances).toEqual([
			{ memberId: 1, name: 'Alice', paidCents: 9000, shareCents: 3000, balanceCents: 6000 },
			{ memberId: 2, name: 'Bob', paidCents: 0, shareCents: 3000, balanceCents: -3000 },
			{ memberId: 3, name: 'Carol', paidCents: 0, shareCents: 3000, balanceCents: -3000 },
		])
	})

	it('uses percentages of unequal expenses', () => {
		const expense = { payerMemberId: 2, amountCents: 10000, splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 8000 }, { memberId: 2, basisPoints: 2000 }] }

		expect(memberBalances([expense], members).map((row) => row.balanceCents)).toEqual([-8000, 8000, 0])
	})

	it('treats a payment to another member as settling the debt', () => {
		const expenses = [equalExpense(1, 6000, [1, 2]), equalExpense(2, 3000, [1])]

		expect(memberBalances(expenses, members).map((row) => row.balanceCents)).toEqual([0, 0, 0])
	})
})

describe('settlements', () => {
	it('lets every debtor pay the creditor', () => {
		const balances = memberBalances([equalExpense(1, 9000, [1, 2, 3])], members)

		expect(settlements(balances)).toEqual([
			{ fromMemberId: 2, toMemberId: 1, cents: 3000 },
			{ fromMemberId: 3, toMemberId: 1, cents: 3000 },
		])
	})

	it('splits a debt across several creditors', () => {
		const balances = [{ memberId: 1, balanceCents: 1000 }, { memberId: 2, balanceCents: 500 }, { memberId: 3, balanceCents: -1500 }]

		expect(settlements(balances)).toEqual([
			{ fromMemberId: 3, toMemberId: 1, cents: 1000 },
			{ fromMemberId: 3, toMemberId: 2, cents: 500 },
		])
	})

	it('returns no payments when everything is settled', () => {
		expect(settlements([{ memberId: 1, balanceCents: 0 }])).toEqual([])
	})
})
