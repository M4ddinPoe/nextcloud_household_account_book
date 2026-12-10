import { FilePickerClosed, getFilePickerBuilder } from '@nextcloud/dialogs'

const FOLDER_MIME_TYPE = 'httpd/unix-directory'

/**
 * @param {object} builder configured file picker builder
 * @param {string} buttonLabel label of the confirming button
 * @return {Promise<string|null>} the picked path, null if the picker was closed
 */
async function pickPath(builder, buttonLabel) {
	const picker = builder
		.setMultiSelect(false)
		.addButton({ label: buttonLabel, variant: 'primary', callback: () => {} })
		.build()
	try {
		return await picker.pick()
	} catch (error) {
		if (error instanceof FilePickerClosed) {
			return null
		}
		throw error
	}
}

/**
 * @param {string} title title of the dialog
 * @param {string} buttonLabel label of the confirming button
 * @return {Promise<string|null>} folder in the user's Nextcloud files, null if none was chosen
 */
export function pickNextcloudFolder(title, buttonLabel) {
	return pickPath(getFilePickerBuilder(title).allowDirectories(true).setMimeTypeFilter([FOLDER_MIME_TYPE]), buttonLabel)
}

/**
 * @param {string} title title of the dialog
 * @param {string} buttonLabel label of the confirming button
 * @param {string[]} mimeTypes types of files to show, all files if empty
 * @return {Promise<string|null>} file in the user's Nextcloud files, null if none was chosen
 */
export function pickNextcloudFile(title, buttonLabel, mimeTypes = []) {
	const builder = getFilePickerBuilder(title).setCanPick((node) => node.type === 'file')
	return pickPath(mimeTypes.length > 0 ? builder.setMimeTypeFilter(mimeTypes) : builder, buttonLabel)
}
