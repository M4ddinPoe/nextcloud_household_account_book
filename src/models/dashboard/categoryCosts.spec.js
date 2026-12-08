import { describe, expect, it } from 'vitest'
import { fixedCostsPerCategory, topLevelCategoryResolver, UNCATEGORIZED_KEY, variableCostsPerCategory } from './categoryCosts.js'

const categories = [
	{ id: 1, parentId: null, name: 'Transport' },
	{ id: 2, parentId: 1, name: 'Auto' },
	{ id: 3, parentId: 2, name: 'Tanken' },
	{ id: 4, parentId: null, name: 'Leben' },
]
const topLevelOf = topLevelCategoryResolver(categories)

describe('category costs', () => {
	it('resolves subcategories at any depth to their top level category', () => {
		expect(topLevelOf(3)).toBe(1)
		expect(topLevelOf(4)).toBe(4)
		expect(topLevelOf(null)).toBe(UNCATEGORIZED_KEY)
		expect(topLevelOf(99)).toBe(UNCATEGORIZED_KEY)
	})

	it('sums fixed expenses per top level category before converting them to a month', () => {
		const entries = [
			{ categoryId: 3, type: 'quarterly_expense', amountCents: 100 },
			{ categoryId: 2, type: 'quarterly_expense', amountCents: 100 },
			{ categoryId: 4, type: 'income', amountCents: 5000 },
			{ categoryId: null, type: 'monthly_expense', amountCents: 700 },
		]

		expect([...fixedCostsPerCategory(entries, topLevelOf)]).toEqual([[1, 67], [UNCATEGORIZED_KEY, 700]])
	})

	it('sums variable expenses per top level category and month', () => {
		const expenses = [
			{ categoryId: 3, date: '2026-11-03', amountCents: 500 },
			{ categoryId: 1, date: '2026-12-24', amountCents: 250 },
			{ categoryId: 4, date: '2026-12-01', amountCents: 100 },
			{ categoryId: 4, date: '2025-12-01', amountCents: 9999 },
		]

		expect([...variableCostsPerCategory(expenses, topLevelOf, ['2026-11', '2026-12'])]).toEqual([[1, [500, 250]], [4, [0, 100]]])
	})
})
