import { n, t } from '@nextcloud/l10n'
import { APP_ID } from '../appId.js'

/**
 * @param {{createdMembers: Array<string>, createdCategories: Array<string>, fixedEntries: number, expenses: number, skipped: number}} summary what the import added
 * @return {Array<string>} one sentence per kind of change, for the success message
 */
export function importSummaryLines(summary) {
	const lines = []
	if (summary.fixedEntries > 0) {
		lines.push(n(APP_ID, '%n fixed entry imported', '%n fixed entries imported', summary.fixedEntries))
	}
	lines.push(n(APP_ID, '%n variable expense imported', '%n variable expenses imported', summary.expenses))
	if (summary.createdMembers.length > 0) {
		lines.push(t(APP_ID, 'New members: {names}', { names: summary.createdMembers.join(', ') }))
	}
	if (summary.createdCategories.length > 0) {
		lines.push(t(APP_ID, 'New categories: {names}', { names: summary.createdCategories.join(', ') }))
	}
	if (summary.skipped > 0) {
		lines.push(n(APP_ID, '%n deleted or empty bill skipped', '%n deleted or empty bills skipped', summary.skipped))
	}
	return lines
}
