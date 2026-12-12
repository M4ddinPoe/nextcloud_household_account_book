import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/**
 * @param {number} projectId household account book
 * @param {number|null} entryId fixed entry, null for the collection
 */
function entriesUrl(projectId, entryId = null) {
	const collectionUrl = generateUrl('/apps/household_account_book/api/projects/{projectId}/fixed-entries', { projectId })
	return entryId === null ? collectionUrl : `${collectionUrl}/${entryId}`
}

/**
 * @param {number} projectId household account book
 * @return {Promise<Array<object>>} all fixed entries of the household account book
 */
export async function fetchFixedEntries(projectId) {
	const response = await axios.get(entriesUrl(projectId))
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {{title: string, amountCents: number, type: string, payerMemberId: number, categoryId: number|null, splitMode: string|null, shares: Array<{memberId: number, basisPoints: number|null}>}} entry new fixed entry
 */
export async function createFixedEntry(projectId, entry) {
	const response = await axios.post(entriesUrl(projectId), entry)
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number} entryId fixed entry to change
 * @param {{title: string, amountCents: number, type: string, payerMemberId: number, categoryId: number|null, splitMode: string|null, shares: Array<{memberId: number, basisPoints: number|null}>}} entry changed values
 */
export async function updateFixedEntry(projectId, entryId, entry) {
	const response = await axios.put(entriesUrl(projectId, entryId), entry)
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number} entryId fixed entry to delete
 */
export async function deleteFixedEntry(projectId, entryId) {
	await axios.delete(entriesUrl(projectId, entryId))
}
