import VariableCostsView from '../views/VariableCostsView.vue'
import { fetchCategories } from '../services/categoryApi.js'
import { fetchExpenses } from '../services/expenseApi.js'
import { fetchProjects } from '../services/projectApi.js'
import { mountWithApp } from './mountWithApp.js'

export const project = {
	id: 5,
	title: 'Family',
	members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }, { id: 2, userId: 'bob', displayName: 'Bob', role: 'member' }],
}

export const equalShares = [{ memberId: 1, basisPoints: null }, { memberId: 2, basisPoints: null }]

/**
 * Mounts the variable costs page of the example project for the current member Bob.
 * The API modules must be mocked by the calling test file.
 *
 * @param {object} shownProject household account book returned by the server
 */
export async function mountVariableCosts(shownProject = project) {
	fetchProjects.mockResolvedValue([shownProject])
	fetchCategories.mockResolvedValue([{ id: 1, parentId: null, name: 'Food' }])
	fetchExpenses.mockResolvedValue([
		{ id: 2, title: 'Groceries', amountCents: 6000, categoryId: 1, date: '2026-12-05', payerMemberId: 1, splitMode: 'equal', shares: equalShares },
		{ id: 1, title: 'Cinema', amountCents: 2000, categoryId: null, date: '2026-11-20', payerMemberId: 2, splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 10000 }] },
	])
	const mounted = await mountWithApp(VariableCostsView, { path: '/projects/5/variable-costs', props: { projectId: 5 } })
	return mounted.wrapper
}

/**
 * @param {object} wrapper mounted component or part of it
 * @param {string} label accessible name of the icon button
 */
export function iconButton(wrapper, label) {
	return wrapper.find(`button[aria-label="${label}"]`)
}

/**
 * @param {object} wrapper mounted view
 * @param {string} text text of the wanted row
 */
export function rowWith(wrapper, text) {
	return wrapper.findAll('tbody tr').find((row) => row.text().includes(text))
}
