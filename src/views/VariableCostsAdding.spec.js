import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ExpenseForm from '../components/expenses/ExpenseForm.vue'
import ShareEditor from '../components/expenses/ShareEditor.vue'
import { createExpense } from '../services/expenseApi.js'
import { equalShares, iconButton, mountVariableCosts, rowWith } from '../test/variableCosts.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/expenseApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'bob', displayName: 'Bob' }) }))

describe('VariableCostsView adding expenses', () => {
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

	it('opens an empty form for the next expense after saving with save and next', async () => {
		createExpense.mockResolvedValue({ id: 3, title: 'Pizza', amountCents: 3000, categoryId: null, date: '2026-12-07', payerMemberId: 2, splitMode: 'equal', shares: equalShares })
		await iconButton(wrapper, 'Add expense').trigger('click')
		const [titleInput, amountInput] = wrapper.findComponent(ExpenseForm).findAll('input')
		await titleInput.setValue('Pizza')
		await amountInput.setValue('30')

		const saveAndNext = wrapper.findAll('button').find((button) => button.text() === 'Save and next')
		await saveAndNext.trigger('click')
		await flushPromises()

		expect(createExpense).toHaveBeenCalledTimes(1)
		expect(rowWith(wrapper, 'Pizza')).toBeDefined()
		const nextForm = wrapper.findComponent(ExpenseForm)
		expect(nextForm.exists()).toBe(true)
		expect(nextForm.findAll('input')[0].element.value).toBe('')
	})

	it('closes the form on enter after a failed save and next', async () => {
		createExpense.mockRejectedValueOnce(new Error('offline'))
		createExpense.mockResolvedValue({ id: 3, title: 'Pizza', amountCents: 3000, categoryId: null, date: '2026-12-07', payerMemberId: 2, splitMode: 'equal', shares: equalShares })
		await iconButton(wrapper, 'Add expense').trigger('click')
		const form = wrapper.findComponent(ExpenseForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Pizza')
		await amountInput.setValue('30')
		await form.findAll('button').find((button) => button.text() === 'Save and next').trigger('click')
		await flushPromises()

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createExpense).toHaveBeenCalledTimes(2)
		expect(wrapper.findComponent(ExpenseForm).exists()).toBe(false)
	})

	it('closes the form after saving with save', async () => {
		createExpense.mockResolvedValue({ id: 3, title: 'Pizza', amountCents: 3000, categoryId: null, date: '2026-12-07', payerMemberId: 2, splitMode: 'equal', shares: equalShares })
		await iconButton(wrapper, 'Add expense').trigger('click')
		const form = wrapper.findComponent(ExpenseForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Pizza')
		await amountInput.setValue('30')

		await form.findAll('button').find((button) => button.text() === 'Save').trigger('click')
		await flushPromises()

		expect(createExpense).toHaveBeenCalledTimes(1)
		expect(wrapper.findComponent(ExpenseForm).exists()).toBe(false)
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
})
