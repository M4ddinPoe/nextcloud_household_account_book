import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ExpenseForm from '../components/expenses/ExpenseForm.vue'
import ShareEditor from '../components/expenses/ShareEditor.vue'
import VariableCostsView from './VariableCostsView.vue'
import { fetchCategories } from '../services/categoryApi.js'
import { createExpense, deleteExpense, fetchExpenses } from '../services/expenseApi.js'
import { fetchProjects } from '../services/projectApi.js'
import { mountWithApp } from '../test/mountWithApp.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/expenseApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'bob', displayName: 'Bob' }) }))

const project = {
	id: 5,
	title: 'Family',
	members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }, { id: 2, userId: 'bob', displayName: 'Bob', role: 'member' }],
}

const equalShares = [{ memberId: 1, basisPoints: null }, { memberId: 2, basisPoints: null }]

/**
 * @param {object} wrapper mounted component or part of it
 * @param {string} label accessible name of the icon button
 */
function iconButton(wrapper, label) {
	return wrapper.find(`button[aria-label="${label}"]`)
}

/**
 * @param {object} wrapper mounted view
 * @param {string} text text of the wanted row
 */
function rowWith(wrapper, text) {
	return wrapper.findAll('tbody tr').find((row) => row.text().includes(text))
}

describe('VariableCostsView', () => {
	let wrapper = null

	beforeEach(async () => {
		vi.resetAllMocks()
		vi.useFakeTimers({ toFake: ['Date'] })
		vi.setSystemTime(new Date(2026, 11, 7, 12))
		fetchProjects.mockResolvedValue([project])
		fetchCategories.mockResolvedValue([{ id: 1, parentId: null, name: 'Food' }])
		fetchExpenses.mockResolvedValue([
			{ id: 2, title: 'Groceries', amountCents: 6000, categoryId: 1, date: '2026-12-05', payerMemberId: 1, splitMode: 'equal', shares: equalShares },
			{ id: 1, title: 'Cinema', amountCents: 2000, categoryId: null, date: '2026-11-20', payerMemberId: 2, splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 10000 }] },
		])
		const mounted = await mountWithApp(VariableCostsView, { path: '/projects/5/variable-costs', props: { projectId: 5 } })
		wrapper = mounted.wrapper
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

	it('adds an expense paid by the current member and shared equally', async () => {
		createExpense.mockResolvedValue({ id: 3, title: 'Pizza', amountCents: 3000, categoryId: null, date: '2026-12-07', payerMemberId: 2, splitMode: 'equal', shares: equalShares })
		await iconButton(wrapper, 'Add expense').trigger('click')
		const form = wrapper.findComponent(ExpenseForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Pizza')
		await amountInput.setValue('30')

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createExpense).toHaveBeenCalledWith(5, {
			title: 'Pizza',
			amountCents: 3000,
			categoryId: null,
			date: '2026-12-07',
			payerMemberId: 2,
			splitMode: 'equal',
			shares: equalShares,
		})
		expect(rowWith(wrapper, 'Pizza')).toBeDefined()
	})

	it('sends percentages of an unequal split', async () => {
		createExpense.mockResolvedValue({ id: 3, title: 'Taxi', amountCents: 1000, categoryId: null, date: '2026-12-07', payerMemberId: 2, splitMode: 'percentage', shares: [] })
		await iconButton(wrapper, 'Add expense').trigger('click')
		const form = wrapper.findComponent(ExpenseForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Taxi')
		await amountInput.setValue('10')
		form.findComponent(ShareEditor).vm.$emit('update:modelValue', {
			isUnequal: true,
			participants: [
				{ memberId: 1, name: 'Alice', isSelected: true, percentText: '25' },
				{ memberId: 2, name: 'Bob', isSelected: true, percentText: '75' },
			],
		})

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createExpense).toHaveBeenCalledWith(5, expect.objectContaining({
			splitMode: 'percentage',
			shares: [{ memberId: 1, basisPoints: 2500 }, { memberId: 2, basisPoints: 7500 }],
		}))
	})

	it('rejects percentages that do not add up to 100 without calling the server', async () => {
		await iconButton(wrapper, 'Add expense').trigger('click')
		const form = wrapper.findComponent(ExpenseForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Taxi')
		await amountInput.setValue('10')
		form.findComponent(ShareEditor).vm.$emit('update:modelValue', {
			isUnequal: true,
			participants: [{ memberId: 1, name: 'Alice', isSelected: true, percentText: '60' }, { memberId: 2, name: 'Bob', isSelected: true, percentText: '60' }],
		})

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createExpense).not.toHaveBeenCalled()
		expect(form.text()).toContain('The percentages must add up to 100 percent.')
	})

	it('lets members delete only the expenses they paid, after confirmation', async () => {
		deleteExpense.mockResolvedValue()
		const confirm = vi.spyOn(window, 'confirm').mockReturnValue(true)
		expect(iconButton(rowWith(wrapper, 'Groceries'), 'Delete').exists()).toBe(false)
		await iconButton(wrapper, 'Previous period').trigger('click')

		await iconButton(rowWith(wrapper, 'Cinema'), 'Delete').trigger('click')
		await flushPromises()

		expect(confirm).toHaveBeenCalledWith('Delete the expense Cinema? It cannot be restored.')
		expect(deleteExpense).toHaveBeenCalledWith(5, 1)
		expect(wrapper.text()).not.toContain('Cinema')
	})

	it('keeps the expense when the deletion is not confirmed', async () => {
		vi.spyOn(window, 'confirm').mockReturnValue(false)
		await iconButton(wrapper, 'Previous period').trigger('click')

		await iconButton(rowWith(wrapper, 'Cinema'), 'Delete').trigger('click')
		await flushPromises()

		expect(deleteExpense).not.toHaveBeenCalled()
		expect(wrapper.text()).toContain('Cinema')
	})
})
