import { t } from '@nextcloud/l10n'
import { computed, ref, watch } from 'vue'
import { APP_ID } from '../../appId.js'
import { fixedCostsPerCategory, topLevelCategoryResolver, UNCATEGORIZED_KEY, variableCostsPerCategory } from '../../models/dashboard/categoryCosts.js'
import { foldUnselected, largestCategories, OTHER_KEY, totalCostsPerCategory } from '../../models/dashboard/categorySelection.js'
import { assignSlots, neutralColor, slotColor } from '../../models/dashboard/chartColors.js'
import { categoryTrendChartData, shareRows } from '../../models/dashboard/chartData.js'

/**
 * @param {import('vue').Ref<Array<{id: number, name: string}>>} categories categories of the household account book
 * @return {function(number|string): string} name of a top level category id, UNCATEGORIZED_KEY or OTHER_KEY
 */
function categoryNamer(categories) {
	return (key) => {
		if (key === OTHER_KEY) {
			return t(APP_ID, 'Other categories')
		}
		return key === UNCATEGORIZED_KEY ? t(APP_ID, 'No category') : categories.value.find((category) => category.id === key)?.name ?? ''
	}
}

/**
 * Costs per top level category for the line chart and both pie charts. The selected categories keep their
 * color in all three; every other category is added up as "other categories".
 *
 * @param {object} sources reactive inputs
 * @param {import('vue').Ref<Array<object>>} sources.categories categories of the household account book
 * @param {import('vue').Ref<Array<object>>} sources.entries fixed entries
 * @param {import('vue').Ref<Array<object>>} sources.expenses variable expenses
 * @param {import('vue').Ref<Array<string>>} sources.months months as "YYYY-MM", oldest first
 * @param {import('vue').Ref<Array<string>>} sources.monthLabels one label per month
 * @param {import('vue').Ref<Array<number|string>>} sources.selectedKeys categories shown on their own
 * @param {import('vue').Ref<{isDark: boolean}>} theme chart theme from useChartTheme
 */
export function useCategoryCosts({ categories, entries, expenses, months, monthLabels, selectedKeys }, theme) {
	const topLevelOf = computed(() => topLevelCategoryResolver(categories.value))
	const fixedCosts = computed(() => fixedCostsPerCategory(entries.value, topLevelOf.value))
	const variableCosts = computed(() => variableCostsPerCategory(expenses.value, topLevelOf.value, months.value))
	const totalCosts = computed(() => totalCostsPerCategory(fixedCosts.value, variableCosts.value, months.value.length))
	const nameOf = categoryNamer(categories)
	const slots = ref(new Map())
	watch(selectedKeys, (keys) => {
		slots.value = assignSlots(slots.value, keys)
	}, { immediate: true })

	/**
	 * @param {number|string} key top level category id, UNCATEGORIZED_KEY or OTHER_KEY
	 */
	function colorOf(key) {
		return slots.value.has(key) ? slotColor(slots.value.get(key), theme.value.isDark) : neutralColor(theme.value.isDark)
	}

	const trendCosts = computed(() => foldUnselected(totalCosts.value, selectedKeys.value))
	const trendChartData = computed(() => categoryTrendChartData(monthLabels.value, trendCosts.value, nameOf, colorOf))
	const trendTableRows = computed(() => [...trendCosts.value].map(([key, values]) => ({ key, label: nameOf(key), values })))
	const fixedShareRows = computed(() => shareRows(foldUnselected(fixedCosts.value, selectedKeys.value)))
	const variableTotals = computed(() => new Map([...variableCosts.value].map(([key, cents]) => [key, cents.reduce((sum, value) => sum + value, 0)])))
	const variableShareRows = computed(() => shareRows(foldUnselected(variableTotals.value, selectedKeys.value)))
	const categoryOptions = computed(() => [...categories.value.filter((category) => category.parentId === null), { id: UNCATEGORIZED_KEY }]
		.map((category) => ({ id: category.id, label: nameOf(category.id) })))

	/**
	 * @return {Array<number|string>} the categories with the highest costs in the range, as default selection
	 */
	function largestKeys() {
		return largestCategories(totalCosts.value)
	}

	return { nameOf, colorOf, trendChartData, trendTableRows, fixedShareRows, variableShareRows, categoryOptions, largestKeys }
}
