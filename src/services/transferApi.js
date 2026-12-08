import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/**
 * @param {number} projectId household account book
 * @param {string} action export, export/files or import
 */
function transferUrl(projectId, action) {
	return generateUrl(`/apps/household_account_book/api/projects/{projectId}/${action}`, { projectId })
}

/**
 * @param {number} projectId household account book
 * @return {Promise<{fileName: string, content: string}>} the export file
 */
export async function fetchExport(projectId) {
	const response = await axios.get(transferUrl(projectId, 'export'))
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {string} folderPath folder in the user's Nextcloud files
 * @return {Promise<string>} path of the saved export file
 */
export async function saveExportToFiles(projectId, folderPath) {
	const response = await axios.post(transferUrl(projectId, 'export/files'), { folderPath })
	return response.data.path
}

/**
 * @param {number} projectId household account book
 * @param {string} format household_account_book or cospend
 * @param {File} file file chosen on the user's device
 * @return {Promise<object>} what the import added
 */
export async function importUploadedFile(projectId, format, file) {
	const formData = new FormData()
	formData.append('format', format)
	formData.append('file', file)
	const response = await axios.post(transferUrl(projectId, 'import'), formData)
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {string} format household_account_book or cospend
 * @param {string} path file in the user's Nextcloud files
 * @return {Promise<object>} what the import added
 */
export async function importNextcloudFile(projectId, format, path) {
	const response = await axios.post(transferUrl(projectId, 'import'), { format, path })
	return response.data
}
