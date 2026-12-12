import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ShareEditor from '../components/expenses/ShareEditor.vue'
import EntryForm from '../components/overview/EntryForm.vue'
import EntrySection from '../components/overview/EntrySection.vue'
import OverviewView from './OverviewView.vue'
import { fetchCategories } from '../services/categoryApi.js'
import { createFixedEntry, fetchFixedEntries } from '../services/fixedEntryApi.js'
import { fetchProjects } from '../services/projectApi.js'
import { mountWithApp } from '../test/mountWithApp.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/fixedEntryApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'bob', displayName: 'Bob' }) }))

const project = {
	id: 5,
	title: 'Family',
	members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }, { id: 2, userId: 'bob', displayName: 'Bob', role: 'member' }],
}

describe('OverviewView sharing fixed expenses', () => {
	let wrapper = null

	/**
	 * @param {string} heading heading of the section
	 * @return {object} the opened form for a new entry of that section
	 */
	async function openNewEntryForm(heading) {
		const section = wrapper.findAllComponents(EntrySection).find((candidate) => candidate.props('heading') === heading)
		await section.find('button[aria-label="Add entry"]').trigger('click')
		const form = section.findComponent(EntryForm)
		const [titleInput, amountInput] = form.findAll('input')
		await titleInput.setValue('Internet')
		await amountInput.setValue('40')
		return form
	}

	beforeEach(async () => {
		vi.resetAllMocks()
		fetchProjects.mockResolvedValue([project])
		fetchFixedEntries.mockResolvedValue([])
		fetchCategories.mockResolvedValue([])
		createFixedEntry.mockImplementation(async (projectId, entry) => ({ id: 9, ...entry }))
		wrapper = (await mountWithApp(OverviewView, { path: '/projects/5/overview', props: { projectId: 5 } })).wrapper
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
	})

	it('names the member column "Paid by" for expenses and "Member" for income', () => {
		const memberHeaders = wrapper.findAllComponents(EntrySection).map((section) => section.findAll('thead th')[2].text())

		expect(memberHeaders).toEqual(['Member', 'Paid by', 'Paid by', 'Paid by'])
	})

	it('lets a member share a fixed expense they pay with other members, by default with everyone', async () => {
		const form = await openNewEntryForm('Monthly expenses')
		expect(form.findComponent({ name: 'NcSelect', props: { inputLabel: 'Paid by' } }).exists()).toBe(true)
		form.findComponent(ShareEditor).vm.$emit('update:modelValue', {
			isUnequal: true,
			participants: [{ memberId: 1, name: 'Alice', isSelected: true, percentText: '25' }, { memberId: 2, name: 'Bob', isSelected: true, percentText: '75' }],
		})

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createFixedEntry).toHaveBeenCalledWith(5, expect.objectContaining({
			type: 'monthly_expense',
			payerMemberId: 2,
			splitMode: 'percentage',
			shares: [{ memberId: 1, basisPoints: 2500 }, { memberId: 2, basisPoints: 7500 }],
		}))
	})

	it('splits a new fixed expense equally among all members', async () => {
		const form = await openNewEntryForm('Yearly expenses')

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createFixedEntry).toHaveBeenCalledWith(5, expect.objectContaining({ splitMode: 'equal', shares: [{ memberId: 1, basisPoints: null }, { memberId: 2, basisPoints: null }] }))
	})

	it('rejects a fixed expense without participants without calling the server', async () => {
		const form = await openNewEntryForm('Monthly expenses')
		form.findComponent(ShareEditor).vm.$emit('update:modelValue', {
			isUnequal: false,
			participants: [{ memberId: 1, name: 'Alice', isSelected: false, percentText: '0' }, { memberId: 2, name: 'Bob', isSelected: false, percentText: '0' }],
		})

		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createFixedEntry).not.toHaveBeenCalled()
		expect(form.text()).toContain('Please choose at least one member who shares the expense.')
	})

	it('does not share income', async () => {
		const form = await openNewEntryForm('Income')

		expect(form.findComponent(ShareEditor).exists()).toBe(false)
		await form.find('form').trigger('submit')
		await flushPromises()

		expect(createFixedEntry).toHaveBeenCalledWith(5, expect.objectContaining({ type: 'income', payerMemberId: 2, splitMode: null, shares: [] }))
	})
})
