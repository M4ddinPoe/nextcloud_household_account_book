import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import { APP_ID } from '../../appId.js'
import { importSummaryLines } from '../../models/importSummary.js'
import { confirmAction } from '../../services/confirmation.js'
import { importNextcloudFile, importUploadedFile } from '../../services/transferApi.js'
import { useCategoryStore } from '../../store/categories.js'
import { useExpenseStore } from '../../store/expenses.js'
import { useFixedEntryStore } from '../../store/fixedEntries.js'
import { useProjectStore } from '../../store/projects.js'

/**
 * @return {Promise<boolean>} true if the user wants to add the entries of the file
 */
function confirmImport() {
	return confirmAction({
		title: t(APP_ID, 'Import file'),
		text: t(APP_ID, 'The import adds its entries to this household account book. Importing the same file twice adds them twice. Continue?'),
		confirmLabel: t(APP_ID, 'Import'),
		severity: 'warning',
	})
}

/**
 * Imports a file into a household account book after confirmation and reloads everything the import may have changed.
 *
 * @param {function(): number} projectId household account book to import into
 */
export function useProjectImport(projectId) {
	const stores = [useProjectStore(), useCategoryStore(), useFixedEntryStore(), useExpenseStore()]
	const isImporting = ref(false)
	const summaryLines = ref([])
	const errorMessage = ref('')

	/**
	 * @param {function(): Promise<object>} sendImport request that imports the file and returns the summary
	 */
	async function runImport(sendImport) {
		if (!await confirmImport()) {
			return
		}
		isImporting.value = true
		summaryLines.value = []
		errorMessage.value = ''
		try {
			summaryLines.value = importSummaryLines(await sendImport())
			const [projectStore, categoryStore, fixedEntryStore, expenseStore] = stores
			await Promise.all([projectStore.loadProjects(), categoryStore.loadCategories(projectId()), fixedEntryStore.loadEntries(projectId()), expenseStore.loadExpenses(projectId())])
		} catch (error) {
			errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The import failed.')
		} finally {
			isImporting.value = false
		}
	}

	return {
		isImporting,
		summaryLines,
		errorMessage,
		importFile: (format, file) => runImport(() => importUploadedFile(projectId(), format, file)),
		importPath: (format, path) => runImport(() => importNextcloudFile(projectId(), format, path)),
	}
}
