import { showConfirmation } from '@nextcloud/dialogs'
import { t } from '@nextcloud/l10n'
import { APP_ID } from '../appId.js'

/**
 * Asks a yes/no question in a Nextcloud dialog. Closing the dialog without an answer counts as no.
 *
 * @param {object} question the question
 * @param {string} question.title heading of the dialog
 * @param {string} question.text what the user confirms
 * @param {string} question.confirmLabel label of the confirming button, e.g. "Delete"
 * @param {'info'|'warning'|'error'} question.severity error for changes that cannot be undone
 * @return {Promise<boolean>} true if the user confirmed
 */
export async function confirmAction({ title, text, confirmLabel, severity }) {
	try {
		return await showConfirmation({ name: title, text, labelConfirm: confirmLabel, labelReject: t(APP_ID, 'Cancel'), severity })
	} catch {
		return false
	}
}
