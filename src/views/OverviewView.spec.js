import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import EntryForm from '../components/overview/EntryForm.vue'
import OverviewView from './OverviewView.vue'
import { createFixedEntry, fetchFixedEntries } from '../services/fixedEntryApi.js'
import { fetchProjects } from '../services/projectApi.js'
import { mountWithApp } from '../test/mountWithApp.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/fixedEntryApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'alice', displayName: 'Alice' }) }))

const project = {
	id: 5,
	title: 'Family',
	members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }, { id: 2, userId: null, displayName: 'Grandma', role: 'member' }],
}

describe('OverviewView', () => {
	let wrapper = null

	beforeEach(async () => {
		vi.resetAllMocks()
		fetchProjects.mockResolvedValue([project])
		fetchFixedEntries.mockResolvedValue([
			{ id: 1, title: 'Salary', amountCents: 300000, type: 'income', memberId: 1 },
			{ id: 2, title: 'Rent', amountCents: 95000, type: 'monthly_expense', memberId: null },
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
	})

	it('adds an entry for a custom member', async () => {
		createFixedEntry.mockResolvedValue({ id: 3, title: 'Pension', amountCents: 120000, type: 'income', memberId: 2 })
		await wrapper.findAll('button').find((button) => button.text() === 'Add entry').trigger('click')
		const form = wrapper.findComponent(EntryForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Pension')
		await amountInput.setValue('1.200,00')
		form.findComponent({ name: 'NcSelect' }).vm.$emit('update:modelValue', { id: 2, label: 'Grandma' })

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createFixedEntry).toHaveBeenCalledWith(5, { title: 'Pension', amountCents: 120000, type: 'income', memberId: 2 })
		expect(wrapper.text()).toContain('Pension')
		expect(wrapper.findComponent(EntryForm).exists()).toBe(false)
	})

	it('rejects invalid amounts without calling the server', async () => {
		await wrapper.findAll('button').find((button) => button.text() === 'Add entry').trigger('click')
		const form = wrapper.findComponent(EntryForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Pension')
		await amountInput.setValue('abc')

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createFixedEntry).not.toHaveBeenCalled()
		expect(form.text()).toContain('Please enter a positive amount')
	})
})
