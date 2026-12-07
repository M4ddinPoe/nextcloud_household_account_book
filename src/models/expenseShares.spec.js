import { describe, expect, it } from 'vitest'
import { allocateCents, basisPointsToInputText, parsePercentToBasisPoints, shareCentsOf } from './expenseShares.js'

describe('allocateCents', () => {
	it('gives leftover cents to the largest remainders and keeps the total', () => {
		const parts = allocateCents(1000, [{ memberId: 1, weight: 1 }, { memberId: 2, weight: 1 }, { memberId: 3, weight: 1 }])

		expect(parts).toEqual([{ memberId: 1, cents: 334 }, { memberId: 2, cents: 333 }, { memberId: 3, cents: 333 }])
	})

	it('divides by weight', () => {
		expect(allocateCents(4250, [{ memberId: 1, weight: 7000 }, { memberId: 2, weight: 3000 }]))
			.toEqual([{ memberId: 1, cents: 2975 }, { memberId: 2, cents: 1275 }])
	})

	it('never loses a cent with uneven weights', () => {
		const parts = allocateCents(9999, [{ memberId: 1, weight: 3333 }, { memberId: 2, weight: 3333 }, { memberId: 3, weight: 3334 }])

		expect(parts.reduce((sum, part) => sum + part.cents, 0)).toBe(9999)
	})

	it('returns zero for every member without weights', () => {
		expect(allocateCents(500, [{ memberId: 1, weight: 0 }])).toEqual([{ memberId: 1, cents: 0 }])
	})
})

describe('shareCentsOf', () => {
	it('splits equal expenses evenly', () => {
		const expense = { amountCents: 3000, splitMode: 'equal', shares: [{ memberId: 1, basisPoints: null }, { memberId: 2, basisPoints: null }] }

		expect(shareCentsOf(expense)).toEqual([{ memberId: 1, cents: 1500 }, { memberId: 2, cents: 1500 }])
	})

	it('splits by percentage', () => {
		const expense = { amountCents: 10000, splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 2500 }, { memberId: 2, basisPoints: 7500 }] }

		expect(shareCentsOf(expense)).toEqual([{ memberId: 1, cents: 2500 }, { memberId: 2, cents: 7500 }])
	})
})

describe('percentages', () => {
	it.each([
		['50', 5000],
		['33,33', 3333],
		['12.5', 1250],
		['100 %', 10000],
		['0', 0],
	])('parses %s', (text, basisPoints) => {
		expect(parsePercentToBasisPoints(text)).toBe(basisPoints)
	})

	it.each(['', 'abc', '100,01', '-5', '1,234'])('rejects %s', (text) => {
		expect(parsePercentToBasisPoints(text)).toBeNull()
	})

	it('formats basis points for input fields', () => {
		expect(basisPointsToInputText(5000)).toBe('50')
		expect(basisPointsToInputText(3333)).toBe('33,33')
		expect(basisPointsToInputText(1250)).toBe('12,50')
	})
})
