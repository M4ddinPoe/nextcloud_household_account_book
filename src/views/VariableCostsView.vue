<template>
	<div v-if="project" class="variable-costs">
		<h2>{{ t(APP_ID, 'Variable costs') }}: {{ project.title }}</h2>
		<NcNoteCard v-if="hasLoadError" type="error" :text="t(APP_ID, 'The expenses could not be loaded.')" />
		<BalanceSection v-if="hasSeveralMembers" :expenses="expenses" :members="project.members" />
		<PeriodFilter v-model="period" />
		<ExpenseList
			:expenses="expensesInPeriod"
			:members="project.members"
			:categories="categories"
			:membership="membership"
			:saveExpense="saveExpense"
			:removeExpense="removeExpense" />
	</div>
</template>

<script setup>
import { getCurrentUser } from '@nextcloud/auth'
import { t } from '@nextcloud/l10n'
import { computed, ref, watch } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import BalanceSection from '../components/expenses/BalanceSection.vue'
import ExpenseList from '../components/expenses/ExpenseList.vue'
import PeriodFilter from '../components/expenses/PeriodFilter.vue'
import { APP_ID } from '../appId.js'
import { isInPeriod, localIsoDate, PERIOD_MONTH, periodContaining } from '../models/period.js'
import { findMembership } from '../models/permissions.js'
import { useCategoryStore } from '../store/categories.js'
import { useExpenseStore } from '../store/expenses.js'
import { useProjectStore } from '../store/projects.js'

const props = defineProps({
	projectId: { type: Number, required: true },
})

const projectStore = useProjectStore()
const expenseStore = useExpenseStore()
const categoryStore = useCategoryStore()
const hasLoadError = ref(false)
const period = ref(periodContaining(PERIOD_MONTH, localIsoDate()))

const project = computed(() => projectStore.projectById(props.projectId))
const membership = computed(() => findMembership(project.value, getCurrentUser()?.uid))
const expenses = computed(() => expenseStore.expensesOf(props.projectId))
const expensesInPeriod = computed(() => expenses.value.filter((expense) => isInPeriod(period.value, expense.date)))
const hasSeveralMembers = computed(() => project.value.members.length > 1)
const categories = computed(() => categoryStore.categoriesOf(props.projectId))

watch(() => props.projectId, async (projectId) => {
	hasLoadError.value = false
	try {
		await Promise.all([expenseStore.loadExpenses(projectId), categoryStore.loadCategories(projectId)])
	} catch {
		hasLoadError.value = true
	}
}, { immediate: true })

/**
 * @param {number|null} expenseId expense to change, null for a new expense
 * @param {object} values all values of the expense
 */
function saveExpense(expenseId, values) {
	return expenseId === null
		? expenseStore.addExpense(props.projectId, values)
		: expenseStore.changeExpense(props.projectId, expenseId, values)
}

/**
 * @param {number} expenseId expense to delete
 */
function removeExpense(expenseId) {
	return expenseStore.removeExpense(props.projectId, expenseId)
}
</script>

<style scoped lang="scss">
.variable-costs {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 6);
	max-width: 900px;
	margin: 0 auto;
	padding: calc(var(--default-grid-baseline) * 4);
}
</style>
