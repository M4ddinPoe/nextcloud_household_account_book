export const OTHER_KEY = 'other'
export const DEFAULT_CATEGORY_COUNT = 5

/**
 * Fixed and variable costs per top level category and month, added up.
 *
 * @param {Map<number|string, number>} fixedCosts monthly fixed cents per category, result of fixedCostsPerCategory
 * @param {Map<number|string, Array<number>>} variableCosts cents per category and month, result of variableCostsPerCategory
 * @param {number} monthCount number of months in the range
 * @return {Map<number|string, Array<number>>} cents per category and month
 */
export function totalCostsPerCategory(fixedCosts, variableCosts, monthCount) {
	const totals = new Map()
	for (const [categoryKey, monthlyCents] of fixedCosts) {
		totals.set(categoryKey, Array.from({ length: monthCount }, () => monthlyCents))
	}
	for (const [categoryKey, centsPerMonth] of variableCosts) {
		const current = totals.get(categoryKey) ?? Array.from({ length: monthCount }, () => 0)
		totals.set(categoryKey, current.map((cents, index) => cents + centsPerMonth[index]))
	}
	return totals
}

/**
 * @param {Map<number|string, Array<number>>} costs cents per category and month
 * @param {number} count how many categories to pick
 * @return {Array<number|string>} the categories with the highest total, highest first
 */
export function largestCategories(costs, count = DEFAULT_CATEGORY_COUNT) {
	return [...costs]
		.map(([categoryKey, centsPerMonth]) => ({ categoryKey, total: centsPerMonth.reduce((sum, cents) => sum + cents, 0) }))
		.filter(({ total }) => total > 0)
		.sort((first, second) => second.total - first.total)
		.slice(0, count)
		.map(({ categoryKey }) => categoryKey)
}

/**
 * Keeps the selected categories and adds up all others under OTHER_KEY, so the number of colors stays small.
 *
 * @param {Map<number|string, (number|Array<number>)>} costs cents per category, a number or one number per month
 * @param {Array<number|string>} selectedKeys categories to show on their own
 * @return {Map<number|string, (number|Array<number>)>} costs of the selected categories in their order, then OTHER_KEY if anything is left
 */
export function foldUnselected(costs, selectedKeys) {
	const folded = new Map(selectedKeys.filter((key) => costs.has(key)).map((key) => [key, costs.get(key)]))
	let other = null
	for (const [categoryKey, value] of costs) {
		if (!selectedKeys.includes(categoryKey)) {
			other = other === null ? value : addCosts(other, value)
		}
	}
	if (other !== null) {
		folded.set(OTHER_KEY, other)
	}
	return folded
}

/**
 * @param {number|Array<number>} first cents or cents per month
 * @param {number|Array<number>} second same shape as first
 */
function addCosts(first, second) {
	return Array.isArray(first) ? first.map((cents, index) => cents + second[index]) : first + second
}
