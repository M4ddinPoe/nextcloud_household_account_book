import { monthlyTotals } from '../summary.js'
import { monthOf } from './months.js'

export const UNCATEGORIZED_KEY = 'none'

/**
 * @param {Array<{id: number, parentId: number|null}>} categories all categories of the household account book
 * @return {function(number|null): number|string} maps a category id to the id of its top level category, unknown or missing ids to UNCATEGORIZED_KEY
 */
export function topLevelCategoryResolver(categories) {
	const parentById = new Map(categories.map((category) => [category.id, category.parentId]))
	return (categoryId) => {
		if (categoryId === null || !parentById.has(categoryId)) {
			return UNCATEGORIZED_KEY
		}
		let currentId = categoryId
		while (parentById.get(currentId) !== null && parentById.has(parentById.get(currentId))) {
			currentId = parentById.get(currentId)
		}
		return currentId
	}
}

/**
 * Current monthly fixed expenses per top level category. Every category is summed in whole cents first
 * and converted to a month once.
 *
 * @param {Array<{categoryId: number|null, type: string, amountCents: number}>} entries fixed entries
 * @param {function(number|null): number|string} topLevelOf result of topLevelCategoryResolver
 * @return {Map<number|string, number>} monthly cents per top level category id or UNCATEGORIZED_KEY
 */
export function fixedCostsPerCategory(entries, topLevelOf) {
	const entriesByCategory = groupBy(entries, (entry) => topLevelOf(entry.categoryId))
	const costs = new Map()
	for (const [categoryKey, categoryEntries] of entriesByCategory) {
		const cents = monthlyTotals(categoryEntries).expenseCents
		if (cents > 0) {
			costs.set(categoryKey, cents)
		}
	}
	return costs
}

/**
 * Variable expenses per top level category and month.
 *
 * @param {Array<{categoryId: number|null, date: string, amountCents: number}>} expenses expenses from the API
 * @param {function(number|null): number|string} topLevelOf result of topLevelCategoryResolver
 * @param {Array<string>} months months as "YYYY-MM", oldest first
 * @return {Map<number|string, Array<number>>} cents per month for every category that has expenses in these months
 */
export function variableCostsPerCategory(expenses, topLevelOf, months) {
	const costs = new Map()
	for (const expense of expenses) {
		const monthIndex = months.indexOf(monthOf(expense.date))
		if (monthIndex === -1) {
			continue
		}
		const categoryKey = topLevelOf(expense.categoryId)
		if (!costs.has(categoryKey)) {
			costs.set(categoryKey, months.map(() => 0))
		}
		costs.get(categoryKey)[monthIndex] += expense.amountCents
	}
	return costs
}

/**
 * @param {Array<object>} items items to group
 * @param {function(object): (number|string)} keyOf key of an item
 * @return {Map<number|string, Array<object>>} items per key in order of first appearance
 */
function groupBy(items, keyOf) {
	const groups = new Map()
	for (const item of items) {
		const key = keyOf(item)
		groups.set(key, [...(groups.get(key) ?? []), item])
	}
	return groups
}
