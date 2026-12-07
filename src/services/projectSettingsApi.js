import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/**
 * @param {string} path path below the app, with {placeholders}
 * @param {object} parameters values for the placeholders
 */
function apiUrl(path, parameters) {
	return generateUrl(`/apps/household_account_book/api${path}`, parameters)
}

/**
 * @param {number} projectId household account book
 * @param {string} title new title
 * @return {Promise<object>} the household account book with its members
 */
export async function renameProject(projectId, title) {
	const response = await axios.put(apiUrl('/projects/{projectId}', { projectId }), { title })
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {{type: string, userId?: string, displayName?: string}} memberRequest Nextcloud user or custom member
 * @return {Promise<object>} the added member
 */
export async function addMember(projectId, memberRequest) {
	const response = await axios.post(apiUrl('/projects/{projectId}/members', { projectId }), memberRequest)
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number} memberId member to remove; their fixed entries become shared entries
 */
export async function removeMember(projectId, memberId) {
	await axios.delete(apiUrl('/projects/{projectId}/members/{memberId}', { projectId, memberId }))
}
