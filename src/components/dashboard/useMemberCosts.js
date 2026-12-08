import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { APP_ID } from '../../appId.js'
import { neutralColor, slotColor } from '../../models/dashboard/chartColors.js'
import { memberCostsChartData, STACK_FIXED } from '../../models/dashboard/chartData.js'
import { fixedCostsPerMember, memberKey, SHARED_KEY, variableCostsPerMember } from '../../models/dashboard/memberCosts.js'

/**
 * Fixed and variable costs per member and month for the bar chart, its table and the month details.
 *
 * @param {object} sources reactive inputs
 * @param {import('vue').Ref<object>} sources.project household account book with members
 * @param {import('vue').Ref<Array<object>>} sources.entries fixed entries
 * @param {import('vue').Ref<Array<object>>} sources.expenses variable expenses
 * @param {import('vue').Ref<Array<string>>} sources.months months as "YYYY-MM", oldest first
 * @param {import('vue').Ref<Array<string>>} sources.monthLabels one label per month
 * @param {import('vue').Ref<{fixed: boolean, variable: boolean}>} sources.visibleStacks which stacks to draw
 * @param {import('vue').Ref<{isDark: boolean}>} theme chart theme from useChartTheme
 */
export function useMemberCosts({ project, entries, expenses, months, monthLabels, visibleStacks }, theme) {
	const members = computed(() => project.value.members)
	const fixedRows = computed(() => fixedCostsPerMember(entries.value, members.value))
	const variableRows = computed(() => variableCostsPerMember(expenses.value, members.value, months.value))

	/**
	 * @param {string} key member key or SHARED_KEY
	 */
	function nameOf(key) {
		return key === SHARED_KEY ? t(APP_ID, 'Shared') : members.value.find((member) => memberKey(member.id) === key)?.displayName ?? ''
	}

	/**
	 * @param {string} key member key or SHARED_KEY
	 */
	function colorOf(key) {
		const memberIndex = members.value.findIndex((member) => memberKey(member.id) === key)
		return memberIndex === -1 ? neutralColor(theme.value.isDark) : slotColor(memberIndex, theme.value.isDark)
	}

	const chartData = computed(() => {
		const data = memberCostsChartData({ monthLabels: monthLabels.value, fixedRows: fixedRows.value, variableRows: variableRows.value, nameOf, colorOf })
		const isVisible = (dataset) => (dataset.stack === STACK_FIXED ? visibleStacks.value.fixed : visibleStacks.value.variable)
		return { ...data, datasets: data.datasets.filter(isVisible) }
	})

	const tableRows = computed(() => [
		...fixedRows.value.map((row) => ({ key: `fixed-${row.key}`, label: `${t(APP_ID, 'Fixed costs')}: ${nameOf(row.key)}`, values: months.value.map(() => row.cents) })),
		...variableRows.value.map((row) => ({ key: `variable-${row.key}`, label: `${t(APP_ID, 'Variable costs')}: ${nameOf(row.key)}`, values: row.centsPerMonth })),
	])

	/**
	 * @param {number} monthIndex position of the month in the range
	 * @return {Array<{key: string, name: string, fixedCents: number, variableCents: number}>} costs of every member and the shared entries
	 */
	function costsInMonth(monthIndex) {
		return fixedRows.value.map((row) => ({
			key: row.key,
			name: nameOf(row.key),
			fixedCents: row.cents,
			variableCents: variableRows.value.find((variableRow) => variableRow.key === row.key)?.centsPerMonth[monthIndex] ?? 0,
		}))
	}

	return { chartData, tableRows, costsInMonth }
}
