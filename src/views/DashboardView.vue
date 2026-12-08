<template>
	<div v-if="project" class="dashboard">
		<h2>{{ t(APP_ID, 'Dashboard') }}: {{ project.title }}</h2>
		<NcNoteCard v-if="hasLoadError" type="error" :text="t(APP_ID, 'The data could not be loaded.')" />
		<DashboardFilters
			v-model:monthCount="monthCount"
			v-model:lastMonth="lastMonth"
			v-model:selectedKeys="selectedKeys"
			:categoryOptions="categoryCosts.categoryOptions.value" />
		<div class="dashboard__grid">
			<DashboardBlock v-if="project.members.length > 1" wide>
				<BalanceSection :expenses="expenses" :members="project.members" />
			</DashboardBlock>
			<DashboardBlock
				:title="t(APP_ID, 'Costs per month')"
				:description="t(APP_ID, 'Left bar: fixed costs, right bar: variable costs. Click a bar for the details of its month.')"
				wide>
				<template #actions>
					<NcCheckboxRadioSwitch v-model="visibleStacks.fixed">
						{{ t(APP_ID, 'Fixed costs') }}
					</NcCheckboxRadioSwitch>
					<NcCheckboxRadioSwitch v-model="visibleStacks.variable">
						{{ t(APP_ID, 'Variable costs') }}
					</NcCheckboxRadioSwitch>
				</template>
				<MonthlyCostsChart :chartData="memberCosts.chartData.value" :theme="theme" @selectMonth="selectedMonthIndex = $event" />
				<template #table>
					<CostTable :rowHeading="t(APP_ID, 'Costs')" :columns="monthLabels" :rows="memberCosts.tableRows.value" />
				</template>
			</DashboardBlock>
			<DashboardBlock v-if="selectedMonthIndex !== null" :title="t(APP_ID, 'Details for {month}', { month: selectedMonthName })" wide>
				<template #actions>
					<IconButton :label="t(APP_ID, 'Close details')" @click="selectedMonthIndex = null">
						<IconClose :size="20" />
					</IconButton>
				</template>
				<MonthDetails
					:memberCosts="memberCosts.costsInMonth(selectedMonthIndex)"
					:expenses="expensesInSelectedMonth"
					:nameOfMember="nameOfMember" />
			</DashboardBlock>
			<DashboardBlock :title="t(APP_ID, 'Costs per category')" :description="t(APP_ID, 'Fixed and variable costs together')" wide>
				<CategoryTrendChart :chartData="categoryCosts.trendChartData.value" :theme="theme" />
				<template #table>
					<CostTable :rowHeading="t(APP_ID, 'Category')" :columns="monthLabels" :rows="categoryCosts.trendTableRows.value" />
				</template>
			</DashboardBlock>
			<DashboardBlock :title="t(APP_ID, 'Fixed costs by category')" :description="t(APP_ID, 'Current amounts per month')">
				<CategoryShareChart
					:rows="categoryCosts.fixedShareRows.value"
					:nameOf="categoryCosts.nameOf"
					:colorOf="categoryCosts.colorOf"
					:ariaLabel="t(APP_ID, 'Pie chart of the fixed costs by category')"
					:theme="theme" />
			</DashboardBlock>
			<DashboardBlock :title="t(APP_ID, 'Variable costs by category')" :description="t(APP_ID, 'Total of the selected months')">
				<CategoryShareChart
					:rows="categoryCosts.variableShareRows.value"
					:nameOf="categoryCosts.nameOf"
					:colorOf="categoryCosts.colorOf"
					:ariaLabel="t(APP_ID, 'Pie chart of the variable costs by category')"
					:theme="theme" />
			</DashboardBlock>
		</div>
	</div>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref, watch } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import IconClose from 'vue-material-design-icons/Close.vue'
import CategoryShareChart from '../components/dashboard/CategoryShareChart.vue'
import CategoryTrendChart from '../components/dashboard/CategoryTrendChart.vue'
import CostTable from '../components/dashboard/CostTable.vue'
import DashboardBlock from '../components/dashboard/DashboardBlock.vue'
import DashboardFilters from '../components/dashboard/DashboardFilters.vue'
import MonthDetails from '../components/dashboard/MonthDetails.vue'
import MonthlyCostsChart from '../components/dashboard/MonthlyCostsChart.vue'
import BalanceSection from '../components/expenses/BalanceSection.vue'
import IconButton from '../components/IconButton.vue'
import { APP_ID } from '../appId.js'
import { useCategoryCosts } from '../components/dashboard/useCategoryCosts.js'
import { useChartTheme } from '../components/dashboard/useChartTheme.js'
import { useDashboardData } from '../components/dashboard/useDashboardData.js'
import { useMemberCosts } from '../components/dashboard/useMemberCosts.js'
import { firstDayOf, monthOf, monthsEndingWith } from '../models/dashboard/months.js'
import { formatMonth, formatShortMonth } from '../models/dateFormat.js'
import { localIsoDate } from '../models/period.js'

const props = defineProps({
	projectId: { type: Number, required: true },
})

const theme = useChartTheme()
const monthCount = ref(6)
const lastMonth = ref(monthOf(localIsoDate()))
const selectedKeys = ref([])
const visibleStacks = ref({ fixed: true, variable: true })
const selectedMonthIndex = ref(null)

const { project, entries, expenses, categories, hasLoadError, isLoaded } = useDashboardData(() => props.projectId)
const months = computed(() => monthsEndingWith(lastMonth.value, monthCount.value))
const monthLabels = computed(() => months.value.map((month) => formatShortMonth(firstDayOf(month))))
const memberCosts = useMemberCosts({ project, entries, expenses, months, monthLabels, visibleStacks }, theme)
const categoryCosts = useCategoryCosts({ categories, entries, expenses, months, monthLabels, selectedKeys }, theme)

const selectedMonthName = computed(() => formatMonth(firstDayOf(months.value[selectedMonthIndex.value])))
const expensesInSelectedMonth = computed(() => expenses.value.filter((expense) => monthOf(expense.date) === months.value[selectedMonthIndex.value]))

watch(months, () => {
	selectedMonthIndex.value = null
})
watch(isLoaded, (loaded) => {
	if (loaded) {
		selectedKeys.value = categoryCosts.largestKeys()
	}
}, { immediate: true })

/**
 * @param {number} memberId member of the household account book
 */
function nameOfMember(memberId) {
	return project.value.members.find((member) => member.id === memberId)?.displayName ?? ''
}
</script>

<style scoped lang="scss">
.dashboard {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 4);
	max-width: 1200px;
	margin: 0 auto;
	padding: calc(var(--default-grid-baseline) * 4);

	&__grid {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(min(100%, 360px), 1fr));
		gap: calc(var(--default-grid-baseline) * 4);
	}
}
</style>
