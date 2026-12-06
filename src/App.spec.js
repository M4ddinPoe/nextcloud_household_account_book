import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import App from './App.vue'
import { fetchProjects } from './services/projectApi.js'

vi.mock('./services/projectApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'alice', displayName: 'Alice' }) }))

describe('App', () => {
	let wrapper = null

	beforeEach(() => {
		document.body.innerHTML = '<div id="skip-actions"></div>'
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
	})

	/**
	 * Mounts the app and waits until the projects are loaded.
	 */
	async function mountApp() {
		wrapper = mount(App, { attachTo: document.body, global: { plugins: [createPinia()] } })
		await flushPromises()
	}

	it('asks to create a household account book when the user has none', async () => {
		fetchProjects.mockResolvedValue([])

		await mountApp()

		expect(wrapper.text()).toContain('Create a household account book')
	})

	it('shows the household account book when one exists', async () => {
		fetchProjects.mockResolvedValue([{ id: 1, title: 'Family', members: [{ id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }] }])

		await mountApp()

		expect(wrapper.text()).toContain('Family')
		expect(wrapper.text()).toContain('Alice')
		expect(wrapper.text()).not.toContain('Create a household account book')
	})

	it('shows an error when loading fails', async () => {
		fetchProjects.mockRejectedValue(new Error('network'))

		await mountApp()

		expect(wrapper.text()).toContain('could not be loaded')
	})
})
