import { describe, expect, it } from 'vitest'
import { foldUnselected, largestCategories, OTHER_KEY, totalCostsPerCategory } from './categorySelection.js'

describe('category selection', () => {
	it('adds fixed costs to every month of the variable costs', () => {
		const totals = totalCostsPerCategory(new Map([[1, 100], [2, 50]]), new Map([[1, [0, 30]], [3, [5, 0]]]), 2)

		expect([...totals]).toEqual([[1, [100, 130]], [2, [50, 50]], [3, [5, 0]]])
	})

	it('picks the categories with the highest total and skips empty ones', () => {
		const costs = new Map([[1, [10, 10]], [2, [50, 0]], [3, [0, 0]], [4, [1, 1]]])

		expect(largestCategories(costs, 2)).toEqual([2, 1])
		expect(largestCategories(costs, 5)).toEqual([2, 1, 4])
	})

	it('adds up unselected categories under other', () => {
		const costs = new Map([[1, [10, 20]], [2, [1, 2]], [3, [3, 4]]])

		expect([...foldUnselected(costs, [3, 1])]).toEqual([[3, [3, 4]], [1, [10, 20]], [OTHER_KEY, [1, 2]]])
		expect([...foldUnselected(new Map([[1, 5], [2, 7], [3, 1]]), [1])]).toEqual([[1, 5], [OTHER_KEY, 8]])
		expect([...foldUnselected(new Map([[1, 5]]), [1, 2])]).toEqual([[1, 5]])
	})
})
