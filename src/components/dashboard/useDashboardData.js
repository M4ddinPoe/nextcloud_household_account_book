import { computed, ref, toValue, watch } from 'vue'
import { useCategoryStore } from '../../store/categories.js'
import { useExpenseStore } from '../../store/expenses.js'
import { useFixedEntryStore } from '../../store/fixedEntries.js'
import { useProjectStore } from '../../store/projects.js'

/**
 * Loads everything the dashboard shows and reloads it when the household account book changes.
 *
 * @param {import('vue').MaybeRefOrGetter<number>} projectId household account book to show
 */
export function useDashboardData(projectId) {
	const projectStore = useProjectStore()
	const expenseStore = useExpenseStore()
	const fixedEntryStore = useFixedEntryStore()
	const categoryStore = useCategoryStore()
	const hasLoadError = ref(false)
	const isLoaded = ref(false)

	watch(() => toValue(projectId), async (id) => {
		hasLoadError.value = false
		isLoaded.value = false
		try {
			await Promise.all([expenseStore.loadExpenses(id), fixedEntryStore.loadEntries(id), categoryStore.loadCategories(id)])
			isLoaded.value = true
		} catch {
			hasLoadError.value = true
		}
	}, { immediate: true })

	return {
		project: computed(() => projectStore.projectById(toValue(projectId))),
		entries: computed(() => fixedEntryStore.entriesOf(toValue(projectId))),
		expenses: computed(() => expenseStore.expensesOf(toValue(projectId))),
		categories: computed(() => categoryStore.categoriesOf(toValue(projectId))),
		hasLoadError,
		isLoaded,
	}
}
