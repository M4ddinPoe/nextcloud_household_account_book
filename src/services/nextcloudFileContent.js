import { getCurrentUser } from '@nextcloud/auth'
import axios from '@nextcloud/axios'
import { generateRemoteUrl } from '@nextcloud/router'

/**
 * @param {string} path file in the user's Nextcloud files
 * @return {Promise<Blob>} its content
 */
export async function fetchNextcloudFile(path) {
	const encodedPath = path.split('/').map(encodeURIComponent).join('/')
	const url = `${generateRemoteUrl('dav')}/files/${encodeURIComponent(getCurrentUser().uid)}${encodedPath}`
	const response = await axios.get(url, { responseType: 'blob' })
	return response.data
}
