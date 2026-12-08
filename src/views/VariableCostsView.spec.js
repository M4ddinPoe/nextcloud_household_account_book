import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { confirmAction } from '../services/confirmation.js'
import { deleteExpense } from '../services/expenseApi.js'
import { iconButton, mountVariableCosts, project, rowWith } from '../test/variableCosts.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/expenseApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('../services/confirmation.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'bob', displayName: 'Bob' }) }))

describe('VariableCostsView', () => {
	let wrapper = null

	beforeEach(async () => {
		vi.resetAllMocks()
		vi.useFakeTimers({ toFake: ['Date'] })
		vi.setSystemTime(new Date(2026, 11, 7, 12))
		wrapper = await mountVariableCosts()
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
		vi.useRealTimers()
		vi.restoreAllMocks()
	})

	it('shows who owes whom across all periods', () => {
		// Groceries: Bob owes Alice 30 €. Cinema: Alice owes Bob 20 €. Together Bob owes Alice 10 €.
		expect(wrapper.find('.balance__payments').text()).toContain('Bob owes Alice')
		expect(wrapper.find('.balance__payments').text()).toMatch(/10[.,]00/)
	})

	it('lists only the expenses of the current month by default', () => {
		const text = wrapper.text()

		expect(text).toContain('Groceries')
		expect(text).toContain('Food')
		expect(text).toContain('for Alice, Bob')
		expect(text).not.toContain('Cinema')
	})

	it('moves to the previous month and to the year view', async () => {
		await iconButton(wrapper, 'Previous period').trigger('click')
		expect(wrapper.text()).toContain('Cinema')
		expect(wrapper.text()).not.toContain('Groceries')

		await wrapper.findAll('input[type="radio"]').find((input) => input.element.value === 'year').setValue(true)
		expect(wrapper.text()).toContain('Cinema')
		expect(wrapper.text()).toContain('Groceries')
	})

	it('lets members delete only the expenses they paid, after confirmation', async () => {
		deleteExpense.mockResolvedValue()
		confirmAction.mockResolvedValue(true)
		expect(iconButton(rowWith(wrapper, 'Groceries'), 'Delete').exists()).toBe(false)
		await iconButton(wrapper, 'Previous period').trigger('click')

		await iconButton(rowWith(wrapper, 'Cinema'), 'Delete').trigger('click')
		await flushPromises()

		expect(confirmAction).toHaveBeenCalledWith(expect.objectContaining({ text: 'Delete the expense Cinema? It cannot be restored.', severity: 'error' }))
		expect(deleteExpense).toHaveBeenCalledWith(5, 1)
		expect(wrapper.text()).not.toContain('Cinema')
	})

	it('keeps the expense when the deletion is not confirmed', async () => {
		confirmAction.mockResolvedValue(false)
		await iconButton(wrapper, 'Previous period').trigger('click')

		await iconButton(rowWith(wrapper, 'Cinema'), 'Delete').trigger('click')
		await flushPromises()

		expect(deleteExpense).not.toHaveBeenCalled()
		expect(wrapper.text()).toContain('Cinema')
	})

	it('hides the balance when the household account book has only one member', async () => {
		wrapper.unmount()
		wrapper = await mountVariableCosts({ ...project, members: [project.members[1]] })

		expect(wrapper.find('.balance').exists()).toBe(false)
		expect(wrapper.text()).toContain('Groceries')
	})
})
