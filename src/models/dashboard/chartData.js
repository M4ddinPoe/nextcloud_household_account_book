export const STACK_FIXED = 'fixed'
export const STACK_VARIABLE = 'variable'

/**
 * Bars per month: one stack of fixed costs and one of variable costs, both split by member.
 * Values stay in cents; the chart formats them.
 *
 * @param {object} input everything the chart shows
 * @param {Array<string>} input.monthLabels one label per month
 * @param {Array<{key: string, cents: number}>} input.fixedRows result of fixedCostsPerMember
 * @param {Array<{key: string, centsPerMonth: Array<number>}>} input.variableRows result of variableCostsPerMember
 * @param {function(string): string} input.nameOf name of a member key
 * @param {function(string): string} input.colorOf color of a member key
 * @return {{labels: Array<string>, datasets: Array<object>}} data for a stacked bar chart
 */
export function memberCostsChartData({ monthLabels, fixedRows, variableRows, nameOf, colorOf }) {
	const fixedDatasets = fixedRows.map((row) => barDataset(row.key, STACK_FIXED, monthLabels.map(() => row.cents), nameOf, colorOf))
	const variableDatasets = variableRows.map((row) => barDataset(row.key, STACK_VARIABLE, row.centsPerMonth, nameOf, colorOf))
	return { labels: monthLabels, datasets: [...fixedDatasets, ...variableDatasets] }
}

/**
 * @param {string} key member key
 * @param {string} stack STACK_FIXED or STACK_VARIABLE
 * @param {Array<number>} data cents per month
 * @param {function(string): string} nameOf name of a member key
 * @param {function(string): string} colorOf color of a member key
 */
function barDataset(key, stack, data, nameOf, colorOf) {
	return { key, stack, label: nameOf(key), data, backgroundColor: colorOf(key) }
}

/**
 * @param {Array<string>} monthLabels one label per month
 * @param {Map<number|string, Array<number>>} costs cents per category and month, already folded
 * @param {function(number|string): string} nameOf name of a category key
 * @param {function(number|string): string} colorOf color of a category key
 * @return {{labels: Array<string>, datasets: Array<object>}} data for a line chart, one line per category
 */
export function categoryTrendChartData(monthLabels, costs, nameOf, colorOf) {
	const datasets = [...costs].map(([key, data]) => ({ key, label: nameOf(key), data, borderColor: colorOf(key), backgroundColor: colorOf(key) }))
	return { labels: monthLabels, datasets }
}

/**
 * @param {Map<number|string, number>} costs cents per category, already folded
 * @return {Array<{key: number|string, cents: number, percent: number}>} share of every category, largest first
 */
export function shareRows(costs) {
	const total = [...costs.values()].reduce((sum, cents) => sum + cents, 0)
	return [...costs]
		.filter(([, cents]) => cents > 0)
		.map(([key, cents]) => ({ key, cents, percent: total === 0 ? 0 : Math.round(cents * 1000 / total) / 10 }))
		.sort((first, second) => second.cents - first.cents)
}

/**
 * @param {Array<{key: number|string, cents: number}>} rows result of shareRows
 * @param {function(number|string): string} nameOf name of a category key
 * @param {function(number|string): string} colorOf color of a category key
 * @return {{labels: Array<string>, datasets: Array<object>}} data for a pie chart
 */
export function shareChartData(rows, nameOf, colorOf) {
	return {
		labels: rows.map((row) => nameOf(row.key)),
		datasets: [{ data: rows.map((row) => row.cents), backgroundColor: rows.map((row) => colorOf(row.key)) }],
	}
}
