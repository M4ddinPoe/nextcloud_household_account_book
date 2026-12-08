import { defineStore } from 'pinia'
import { ref } from 'vue'
import { createCategory, deleteCategory, fetchCategories, moveCategory, renameCategory } from '../services/categoryApi.js'

export const useCategoryStore = defineStore('categories', () => {
	const categoriesByProject = ref({})

	/**
	 * @param {number} projectId household account book
	 * @return {Array<{id: number, parentId: number|null, name: string, sortOrder: number}>} categories as flat list
	 */
	function categoriesOf(projectId) {
		return categoriesByProject.value[projectId] ?? []
	}

	/**
	 * @param {number} projectId household account book
	 */
	async function loadCategories(projectId) {
		categoriesByProject.value[projectId] = await fetchCategories(projectId)
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number|null} parentId parent category, null for a top level category
	 * @param {string} name name of the new category
	 */
	async function addCategory(projectId, parentId, name) {
		const category = await createCategory(projectId, parentId, name)
		categoriesByProject.value[projectId] = [...categoriesOf(projectId), category]
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number} categoryId category to rename
	 * @param {string} name new name
	 */
	async function changeCategoryName(projectId, categoryId, name) {
		const changedCategory = await renameCategory(projectId, categoryId, name)
		categoriesByProject.value[projectId] = categoriesOf(projectId)
			.map((category) => category.id === categoryId ? changedCategory : category)
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number} categoryId category to move among its siblings
	 * @param {'up'|'down'} direction one position up or down
	 */
	async function changeCategoryPosition(projectId, categoryId, direction) {
		categoriesByProject.value[projectId] = await moveCategory(projectId, categoryId, direction)
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number} categoryId category to delete together with its subcategories
	 */
	async function removeCategory(projectId, categoryId) {
		const deletedIds = await deleteCategory(projectId, categoryId)
		categoriesByProject.value[projectId] = categoriesOf(projectId).filter((category) => !deletedIds.includes(category.id))
	}

	return { categoriesOf, loadCategories, addCategory, changeCategoryName, changeCategoryPosition, removeCategory }
})
