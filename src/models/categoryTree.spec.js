import { describe, expect, it } from 'vitest'
import { buildCategoryTree, categoryOptions, countDescendants } from './categoryTree.js'

const categories = [
	{ id: 4, parentId: null, name: 'Transport' },
	{ id: 5, parentId: 4, name: 'Auto' },
	{ id: 6, parentId: 5, name: 'Werkstatt' },
	{ id: 7, parentId: 5, name: 'Tanken' },
	{ id: 1, parentId: null, name: 'Leben' },
]

describe('category tree', () => {
	it('nests categories and sorts siblings by name', () => {
		expect(buildCategoryTree(categories)).toEqual([
			{ id: 1, name: 'Leben', children: [] },
			{
				id: 4,
				name: 'Transport',
				children: [{
					id: 5,
					name: 'Auto',
					children: [{ id: 7, name: 'Tanken', children: [] }, { id: 6, name: 'Werkstatt', children: [] }],
				}],
			},
		])
	})

	it('counts subcategories at any depth', () => {
		const [leben, transport] = buildCategoryTree(categories)

		expect(countDescendants(leben)).toBe(0)
		expect(countDescendants(transport)).toBe(3)
	})

	it('lists options in tree order with their depth', () => {
		expect(categoryOptions(categories)).toEqual([
			{ id: 1, label: 'Leben', depth: 0 },
			{ id: 4, label: 'Transport', depth: 0 },
			{ id: 5, label: 'Auto', depth: 1 },
			{ id: 7, label: 'Tanken', depth: 2 },
			{ id: 6, label: 'Werkstatt', depth: 2 },
		])
	})
})
