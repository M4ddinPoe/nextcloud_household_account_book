import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import EntryForm from '../components/overview/EntryForm.vue'
import OverviewView from './OverviewView.vue'
import { fetchCategories } from '../services/categoryApi.js'
import { createFixedEntry, deleteFixedEntry, fetchFixedEntries, updateFixedEntry } from '../services/fixedEntryApi.js'
import { fetchProjects } from '../services/projectApi.js'
import { mountWithApp } from '../test/mountWithApp.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/fixedEntryApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'alice', displayName: 'Alice' }) }))

const bothEqually = [{ memberId: 1, basisPoints: null }, { memberId: 2, basisPoints: null }]

const project = {
	id: 5,
	title: 'Family',
	members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }, { id: 2, userId: null, displayName: 'Grandma', role: 'member' }],
}

/**
 * @param {object} wrapper mounted component or part of it
 * @param {string} label accessible name of the icon button
 */
function iconButton(wrapper, label) {
	return wrapper.find(`button[aria-label="${label}"]`)
}

/**
 * @param {object} form mounted EntryForm
 */
function selects(form) {
	const [categorySelect, memberSelect] = form.findAllComponents({ name: 'NcSelect' })
	return { categorySelect, memberSelect }
}

describe('OverviewView', () => {
	let wrapper = null

	beforeEach(async () => {
		vi.resetAllMocks()
		fetchProjects.mockResolvedValue([project])
		fetchFixedEntries.mockResolvedValue([
			{ id: 1, title: 'Salary', amountCents: 300000, type: 'income', payerMemberId: 1, categoryId: null, splitMode: null, shares: [] },
			{ id: 2, title: 'Rent', amountCents: 95000, type: 'monthly_expense', payerMemberId: null, categoryId: 2, splitMode: 'equal', shares: bothEqually },
		])
		fetchCategories.mockResolvedValue([
			{ id: 1, parentId: null, name: 'Life' },
			{ id: 2, parentId: 1, name: 'Housing' },
		])
		const mounted = await mountWithApp(OverviewView, { path: '/projects/5/overview', props: { projectId: 5 } })
		wrapper = mounted.wrapper
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
	})

	it('shows all sections with their entries and the summary', () => {
		const text = wrapper.text()

		for (const heading of ['Income', 'Monthly expenses', 'Quarterly expenses', 'Yearly expenses', 'Monthly summary']) {
			expect(text).toContain(heading)
		}
		expect(text).toContain('Salary')
		expect(text).toContain('Rent')
		expect(text).toContain('Shared')
		expect(wrapper.findAll('tbody tr').find((row) => row.text().includes('Rent')).text()).toContain('Housing')
	})

	it('marks the table headers as column headers for screen readers', () => {
		const headers = wrapper.findAll('thead th')

		expect(headers.length).toBeGreaterThan(0)
		expect(headers.every((header) => header.attributes('scope') === 'col')).toBe(true)
	})

	it('adds an entry for a custom member', async () => {
		createFixedEntry.mockResolvedValue({ id: 3, title: 'Pension', amountCents: 120000, type: 'income', payerMemberId: 2, categoryId: null, splitMode: null, shares: [] })
		await iconButton(wrapper, 'Add entry').trigger('click')
		const form = wrapper.findComponent(EntryForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Pension')
		await amountInput.setValue('1.200,00')
		selects(form).memberSelect.vm.$emit('update:modelValue', { id: 2, label: 'Grandma' })

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createFixedEntry).toHaveBeenCalledWith(5, { title: 'Pension', amountCents: 120000, type: 'income', payerMemberId: 2, categoryId: null, splitMode: null, shares: [] })
		expect(wrapper.text()).toContain('Pension')
		expect(wrapper.findComponent(EntryForm).exists()).toBe(false)
	})

	it('rejects invalid amounts without calling the server', async () => {
		await iconButton(wrapper, 'Add entry').trigger('click')
		const form = wrapper.findComponent(EntryForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Pension')
		await amountInput.setValue('abc')

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createFixedEntry).not.toHaveBeenCalled()
		expect(form.text()).toContain('Please enter a positive amount')
	})

	it('offers all categories indented by level', async () => {
		await iconButton(wrapper, 'Add entry').trigger('click')

		expect(selects(wrapper.findComponent(EntryForm)).categorySelect.props('options')).toEqual([
			{ id: 1, label: 'Life', depth: 0 },
			{ id: 2, label: 'Housing', depth: 1 },
		])
	})

	it('changes the category of an entry', async () => {
		updateFixedEntry.mockResolvedValue({ id: 2, title: 'Rent', amountCents: 95000, type: 'monthly_expense', payerMemberId: 1, categoryId: 1, splitMode: 'equal', shares: bothEqually })
		const rentRow = wrapper.findAll('tbody tr').find((row) => row.text().includes('Rent'))
		await iconButton(rentRow, 'Edit').trigger('click')
		const form = wrapper.findComponent(EntryForm)
		selects(form).categorySelect.vm.$emit('update:modelValue', { id: 1, label: 'Life', depth: 0 })

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(updateFixedEntry).toHaveBeenCalledWith(5, 2, { title: 'Rent', amountCents: 95000, type: 'monthly_expense', payerMemberId: 1, categoryId: 1, splitMode: 'equal', shares: bothEqually })
		expect(wrapper.findAll('tbody tr').find((row) => row.text().includes('Rent')).text()).toContain('Life')
	})

	it('deletes an entry with the delete icon', async () => {
		deleteFixedEntry.mockResolvedValue()
		const salaryRow = wrapper.findAll('tbody tr').find((row) => row.text().includes('Salary'))

		await iconButton(salaryRow, 'Delete').trigger('click')
		await flushPromises()

		expect(deleteFixedEntry).toHaveBeenCalledWith(5, 1)
		expect(wrapper.text()).not.toContain('Salary')
	})
})
