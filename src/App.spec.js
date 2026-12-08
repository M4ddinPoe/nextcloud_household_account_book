import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import App from './App.vue'
import { fetchCategories } from './services/categoryApi.js'
import { fetchExpenses } from './services/expenseApi.js'
import { fetchFixedEntries } from './services/fixedEntryApi.js'
import { fetchProjects } from './services/projectApi.js'
import { mountWithApp } from './test/mountWithApp.js'

vi.mock('./services/projectApi.js')
vi.mock('./services/fixedEntryApi.js')
vi.mock('./services/expenseApi.js')
vi.mock('./services/categoryApi.js')
vi.mock('vue-chartjs', () => import('./test/chartStubs.js'))
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'alice', displayName: 'Alice' }) }))

const familyProject = { id: 1, title: 'Family', members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }] }

describe('App', () => {
	let wrapper = null

	beforeEach(() => {
		vi.resetAllMocks()
		fetchFixedEntries.mockResolvedValue([])
		fetchExpenses.mockResolvedValue([])
		fetchCategories.mockResolvedValue([])
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
	})

	it('asks to create a household account book when the user has none', async () => {
		fetchProjects.mockResolvedValue([])

		const mounted = await mountWithApp(App)
		wrapper = mounted.wrapper

		expect(mounted.router.currentRoute.value.name).toBe('create-project')
		expect(wrapper.text()).toContain('Create a household account book')
	})

	it('opens the dashboard of the first household account book with navigation', async () => {
		fetchProjects.mockResolvedValue([familyProject, { id: 2, title: 'Holiday', members: [] }])

		const mounted = await mountWithApp(App)
		wrapper = mounted.wrapper

		expect(mounted.router.currentRoute.value.fullPath).toBe('/projects/1/dashboard')
		expect(wrapper.text()).toContain('Family')
		expect(wrapper.text()).toContain('Dashboard')
		expect(wrapper.text()).toContain('Fixed costs')
	})

	it('redirects to the start for household account books the user is no member of', async () => {
		fetchProjects.mockResolvedValue([familyProject])

		const mounted = await mountWithApp(App, { path: '/projects/99/overview' })
		wrapper = mounted.wrapper

		expect(mounted.router.currentRoute.value.fullPath).toBe('/projects/1/dashboard')
	})

	it('shows an error when loading fails', async () => {
		fetchProjects.mockRejectedValue(new Error('network'))

		const mounted = await mountWithApp(App)
		wrapper = mounted.wrapper

		expect(wrapper.text()).toContain('could not be loaded')
	})
})
