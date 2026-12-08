import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import CategoryNameForm from '../components/setup/CategoryNameForm.vue'
import SetupView from './SetupView.vue'
import { createCategory, deleteCategory, fetchCategories, moveCategory } from '../services/categoryApi.js'
import { confirmAction } from '../services/confirmation.js'
import { fetchFixedEntries } from '../services/fixedEntryApi.js'
import { fetchProjects } from '../services/projectApi.js'
import { removeMember } from '../services/projectSettingsApi.js'
import { mountWithApp } from '../test/mountWithApp.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/projectSettingsApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('../services/fixedEntryApi.js')
vi.mock('../services/confirmation.js')

const currentUser = vi.hoisted(() => ({ uid: 'alice', displayName: 'Alice' }))
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => currentUser }))

const project = {
	id: 5,
	title: 'Family',
	members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }, { id: 2, userId: 'bob', displayName: 'Bob', role: 'member' }],
}

/**
 * @param {object} wrapper mounted component
 * @param {string} label accessible label of the icon button
 */
function button(wrapper, label) {
	return wrapper.findAll('button').find((candidate) => candidate.attributes('aria-label') === label)
}

describe('SetupView', () => {
	let wrapper = null

	/**
	 * @param {string} name visible name of the category
	 */
	function categoryNode(name) {
		return wrapper.findAll('.category-node').find((node) => node.find('.category-node__name').text() === name)
	}

	/**
	 * @return {Array<string>} names of the top level categories in the shown order
	 */
	function topLevelNames() {
		return wrapper.findAll('.category-settings > ul > .category-node > .category-node__row .category-node__name').map((name) => name.text())
	}

	/**
	 * @param {string} userId Nextcloud user who opens the page
	 */
	async function mountAs(userId) {
		currentUser.uid = userId
		const mounted = await mountWithApp(SetupView, { path: '/projects/5/setup', props: { projectId: 5 } })
		wrapper = mounted.wrapper
	}

	beforeEach(() => {
		vi.resetAllMocks()
		fetchProjects.mockResolvedValue([structuredClone(project)])
		fetchCategories.mockResolvedValue([
			{ id: 1, parentId: null, name: 'Transport', sortOrder: 0 },
			{ id: 2, parentId: 1, name: 'Auto', sortOrder: 0 },
			{ id: 3, parentId: null, name: 'Leben', sortOrder: 1 },
		])
		fetchFixedEntries.mockResolvedValue([])
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
	})

	it('shows title, members and category tree', async () => {
		await mountAs('alice')

		expect(wrapper.find('input').element.value).toBe('Family')
		expect(wrapper.text()).toContain('Bob')
		expect(wrapper.text()).toContain('Transport')
		expect(wrapper.text()).toContain('Auto')
	})

	it('lets members only read the setup', async () => {
		await mountAs('bob')

		expect(wrapper.text()).toContain('Only the admin can change the setup.')
		expect(button(wrapper, 'Add category')).toBeUndefined()
		expect(button(wrapper, 'Remove')).toBeUndefined()
	})

	it('adds a subcategory', async () => {
		createCategory.mockResolvedValue({ id: 3, parentId: 2, name: 'Tanken' })
		await mountAs('alice')
		const autoNode = wrapper.findAll('.category-node').find((node) => node.find('.category-node__name').text() === 'Auto')
		await button(autoNode, 'Add subcategory').trigger('click')
		const form = wrapper.findComponent(CategoryNameForm)
		await form.find('input').setValue('Tanken')

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createCategory).toHaveBeenCalledWith(5, 2, 'Tanken')
		expect(wrapper.text()).toContain('Tanken')
	})

	it('shows the categories in their saved order and disables arrows at the edges', async () => {
		await mountAs('alice')

		expect(topLevelNames()).toEqual(['Transport', 'Leben'])
		expect(button(categoryNode('Transport'), 'Move up').attributes('disabled')).toBeDefined()
		expect(button(categoryNode('Leben'), 'Move down').attributes('disabled')).toBeDefined()
	})

	it('moves a category and shows the new order', async () => {
		moveCategory.mockResolvedValue([
			{ id: 1, parentId: null, name: 'Transport', sortOrder: 1 },
			{ id: 2, parentId: 1, name: 'Auto', sortOrder: 0 },
			{ id: 3, parentId: null, name: 'Leben', sortOrder: 0 },
		])
		await mountAs('alice')

		await button(categoryNode('Leben'), 'Move up').trigger('click')
		await flushPromises()

		expect(moveCategory).toHaveBeenCalledWith(5, 3, 'up')
		expect(topLevelNames()).toEqual(['Leben', 'Transport'])
	})

	it('deletes a category with its subcategories after confirmation', async () => {
		confirmAction.mockResolvedValue(true)
		deleteCategory.mockResolvedValue([1, 2])
		await mountAs('alice')

		await button(wrapper.find('.category-node'), 'Delete').trigger('click')
		await flushPromises()

		expect(confirmAction).toHaveBeenCalledWith(expect.objectContaining({ text: 'Delete the category Transport and its subcategory? Their entries will be kept without a category.' }))
		expect(wrapper.text()).not.toContain('Transport')
	})

	it('removes a member after confirmation and reloads the fixed entries', async () => {
		confirmAction.mockResolvedValue(true)
		removeMember.mockResolvedValue()
		await mountAs('alice')

		await button(wrapper, 'Remove').trigger('click')
		await flushPromises()

		expect(removeMember).toHaveBeenCalledWith(5, 2)
		expect(fetchFixedEntries).toHaveBeenCalledWith(5)
		expect(wrapper.text()).not.toContain('Bob')
	})
})
