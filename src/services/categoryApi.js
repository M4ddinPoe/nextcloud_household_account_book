import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/**
 * @param {number} projectId household account book
 * @param {number|null} categoryId category, null for the collection
 */
function categoriesUrl(projectId, categoryId = null) {
	const collectionUrl = generateUrl('/apps/household_account_book/api/projects/{projectId}/categories', { projectId })
	return categoryId === null ? collectionUrl : `${collectionUrl}/${categoryId}`
}

/**
 * @param {number} projectId household account book
 * @return {Promise<Array<{id: number, parentId: number|null, name: string}>>} all categories as flat list
 */
export async function fetchCategories(projectId) {
	const response = await axios.get(categoriesUrl(projectId))
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number|null} parentId parent category, null for a top level category
 * @param {string} name name of the new category
 */
export async function createCategory(projectId, parentId, name) {
	const response = await axios.post(categoriesUrl(projectId), { parentId, name })
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number} categoryId category to rename
 * @param {string} name new name
 */
export async function renameCategory(projectId, categoryId, name) {
	const response = await axios.put(categoriesUrl(projectId, categoryId), { name })
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number} categoryId category to move among its siblings
 * @param {'up'|'down'} direction one position up or down
 * @return {Promise<Array<object>>} all categories in their new order
 */
export async function moveCategory(projectId, categoryId, direction) {
	const response = await axios.post(`${categoriesUrl(projectId, categoryId)}/move`, { direction })
	return response.data
}

/**
 * @param {number} projectId household account book
 * @param {number} categoryId category to delete together with its subcategories
 * @return {Promise<Array<number>>} ids of all deleted categories
 */
export async function deleteCategory(projectId, categoryId) {
	const response = await axios.delete(categoriesUrl(projectId, categoryId))
	return response.data.deletedIds
}
