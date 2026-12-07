import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createCategory, deleteCategory, fetchCategories, renameCategory } from '../services/categoryApi.js'
import { useCategoryStore } from './categories.js'

vi.mock('../services/categoryApi.js')

describe('category store', () => {
	let store

	beforeEach(async () => {
		setActivePinia(createPinia())
		vi.resetAllMocks()
		fetchCategories.mockResolvedValue([
			{ id: 1, parentId: null, name: 'Transport' },
			{ id: 2, parentId: 1, name: 'Auto' },
			{ id: 3, parentId: null, name: 'Leben' },
		])
		store = useCategoryStore()
		await store.loadCategories(5)
	})

	it('adds created categories', async () => {
		createCategory.mockResolvedValue({ id: 4, parentId: 2, name: 'Tanken' })

		await store.addCategory(5, 2, 'Tanken')

		expect(createCategory).toHaveBeenCalledWith(5, 2, 'Tanken')
		expect(store.categoriesOf(5)).toHaveLength(4)
	})

	it('replaces renamed categories', async () => {
		renameCategory.mockResolvedValue({ id: 3, parentId: null, name: 'Wohnen' })

		await store.changeCategoryName(5, 3, 'Wohnen')

		expect(store.categoriesOf(5).find((category) => category.id === 3).name).toBe('Wohnen')
	})

	it('removes all categories deleted by the server', async () => {
		deleteCategory.mockResolvedValue([1, 2])

		await store.removeCategory(5, 1)

		expect(store.categoriesOf(5).map((category) => category.name)).toEqual(['Leben'])
	})
})
