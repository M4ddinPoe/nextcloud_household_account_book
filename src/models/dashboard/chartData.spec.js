import { describe, expect, it } from 'vitest'
import { categoryTrendChartData, memberCostsChartData, shareChartData, shareRows, STACK_FIXED, STACK_VARIABLE } from './chartData.js'

const nameOf = (key) => `name ${key}`
const colorOf = (key) => `color ${key}`

describe('chart data', () => {
	it('repeats fixed costs every month and stacks fixed and variable costs separately', () => {
		const data = memberCostsChartData({
			monthLabels: ['Nov', 'Dez'],
			fixedRows: [{ key: 'member:1', cents: 100 }, { key: 'shared', cents: 50 }],
			variableRows: [{ key: 'member:1', centsPerMonth: [5, 7] }],
			nameOf,
			colorOf,
		})

		expect(data.labels).toEqual(['Nov', 'Dez'])
		expect(data.datasets).toEqual([
			{ key: 'member:1', stack: STACK_FIXED, label: 'name member:1', data: [100, 100], backgroundColor: 'color member:1' },
			{ key: 'shared', stack: STACK_FIXED, label: 'name shared', data: [50, 50], backgroundColor: 'color shared' },
			{ key: 'member:1', stack: STACK_VARIABLE, label: 'name member:1', data: [5, 7], backgroundColor: 'color member:1' },
		])
	})

	it('draws one line per category', () => {
		const data = categoryTrendChartData(['Nov'], new Map([[4, [10]], ['other', [3]]]), nameOf, colorOf)

		expect(data.datasets.map((dataset) => [dataset.key, dataset.label, dataset.data, dataset.borderColor]))
			.toEqual([[4, 'name 4', [10], 'color 4'], ['other', 'name other', [3], 'color other']])
	})

	it('computes shares to one decimal, largest first, without empty categories', () => {
		const rows = shareRows(new Map([[1, 100], [2, 200], [3, 0]]))

		expect(rows).toEqual([{ key: 2, cents: 200, percent: 66.7 }, { key: 1, cents: 100, percent: 33.3 }])
		expect(shareChartData(rows, nameOf, colorOf)).toEqual({
			labels: ['name 2', 'name 1'],
			datasets: [{ data: [200, 100], backgroundColor: ['color 2', 'color 1'] }],
		})
	})
})
