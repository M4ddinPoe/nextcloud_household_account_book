import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import DashboardView from './DashboardView.vue'
import { fetchCategories } from '../services/categoryApi.js'
import { fetchExpenses } from '../services/expenseApi.js'
import { fetchFixedEntries } from '../services/fixedEntryApi.js'
import { fetchProjects } from '../services/projectApi.js'
import { mountWithApp } from '../test/mountWithApp.js'
import { equalShares, iconButton, project } from '../test/variableCosts.js'

vi.mock('../services/projectApi.js')
vi.mock('../services/expenseApi.js')
vi.mock('../services/categoryApi.js')
vi.mock('../services/fixedEntryApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'bob', displayName: 'Bob' }) }))
vi.mock('vue-chartjs', () => import('../test/chartStubs.js'))

/**
 * @param {object} wrapper mounted dashboard
 * @param {string} name Bar, Line or Pie
 */
function chart(wrapper, name) {
	return wrapper.findAllComponents({ name })
}

describe('DashboardView', () => {
	let wrapper = null

	beforeEach(async () => {
		vi.resetAllMocks()
		vi.useFakeTimers({ toFake: ['Date'] })
		vi.setSystemTime(new Date(2026, 11, 7, 12))
		fetchProjects.mockResolvedValue([project])
		fetchCategories.mockResolvedValue([
			{ id: 1, parentId: null, name: 'Food' },
			{ id: 2, parentId: null, name: 'Housing' },
			{ id: 3, parentId: 2, name: 'Rent' },
		])
		fetchFixedEntries.mockResolvedValue([
			{ id: 1, title: 'Rent', amountCents: 90000, type: 'monthly_expense', payerMemberId: null, categoryId: 3, splitMode: 'equal', shares: [] },
			{ id: 2, title: 'Phone', amountCents: 2000, type: 'monthly_expense', payerMemberId: 2, categoryId: null, splitMode: 'equal', shares: [{ memberId: 2, basisPoints: null }] },
			{ id: 3, title: 'Salary', amountCents: 300000, type: 'income', payerMemberId: 1, categoryId: null, splitMode: null, shares: [] },
		])
		fetchExpenses.mockResolvedValue([
			{ id: 2, title: 'Groceries', amountCents: 6000, categoryId: 1, date: '2026-12-05', payerMemberId: 1, splitMode: 'equal', shares: equalShares },
			{ id: 1, title: 'Cinema', amountCents: 2000, categoryId: null, date: '2026-11-20', payerMemberId: 2, splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 10000 }] },
		])
		wrapper = (await mountWithApp(DashboardView, { path: '/projects/5/dashboard', props: { projectId: 5 } })).wrapper
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
		vi.useRealTimers()
		document.body.removeAttribute('data-themes')
		document.body.style.removeProperty('--color-main-background')
		vi.restoreAllMocks()
	})

	it('shows who owes whom when there are several members', () => {
		expect(wrapper.find('.balance__payments').text()).toContain('Bob owes Alice')
	})

	it('stacks the fixed and variable costs of every member over the last six months', () => {
		const datasets = chart(wrapper, 'Bar')[0].props('data').datasets
		const shared = datasets.find((dataset) => dataset.stack === 'fixed' && dataset.label === 'Shared')
		const bobVariable = datasets.find((dataset) => dataset.stack === 'variable' && dataset.label === 'Bob')

		expect(shared.data).toEqual([90000, 90000, 90000, 90000, 90000, 90000])
		expect(bobVariable.data).toEqual([0, 0, 0, 0, 0, 3000])
		expect(datasets.some((dataset) => dataset.data.includes(300000))).toBe(false)
	})

	it('repaints the charts when Nextcloud switches to the dark theme', async () => {
		const aliceFixedColor = () => chart(wrapper, 'Bar')[0].props('data').datasets.find((dataset) => dataset.label === 'Alice').backgroundColor
		expect(aliceFixedColor()).toBe('#257de0')

		document.body.style.setProperty('--color-main-background', '#171717')
		document.body.setAttribute('data-themes', 'dark')
		await new Promise((resolve) => setTimeout(resolve))
		await wrapper.vm.$nextTick()

		expect(aliceFixedColor()).toBe('#338ced')
	})

	it('hides the fixed costs when they are switched off', async () => {
		await wrapper.findAll('input[type="checkbox"]')[0].setValue(false)

		expect(chart(wrapper, 'Bar')[0].props('data').datasets.every((dataset) => dataset.stack === 'variable')).toBe(true)
	})

	it('shows the details of a clicked month until they are closed', async () => {
		await chart(wrapper, 'Bar')[0].props('options').onClick(null, [{ index: 4 }])
		await wrapper.vm.$nextTick()

		expect(wrapper.text()).toContain('Details for November 2026')
		expect(wrapper.text()).toContain('Cinema')

		await iconButton(wrapper, 'Close details').trigger('click')
		expect(wrapper.text()).not.toContain('Details for')
	})

	it('adds subcategories to their top level category in the pie charts', () => {
		const [fixedPie] = wrapper.findAll('.category-share')

		expect(fixedPie.text()).toContain('Housing')
		expect(fixedPie.text()).toContain('No category')
		expect(fixedPie.text()).not.toContain('Rent')
	})

	it('shows fewer months and moves the range back', async () => {
		await wrapper.findAll('input[type="radio"]').find((input) => input.element.value === '3').setValue(true)
		await iconButton(wrapper, 'Previous month').trigger('click')

		expect(chart(wrapper, 'Line')[0].props('data').labels).toHaveLength(3)
		expect(wrapper.text()).toContain('September 2026 – November 2026')
	})
})
