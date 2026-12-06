import { flushPromises } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import AddCustomMember from '../components/AddCustomMember.vue'
import AddUserMember from '../components/AddUserMember.vue'
import CreateProjectView from './CreateProjectView.vue'
import { createProject, fetchProjects } from '../services/projectApi.js'
import { mountWithApp } from '../test/mountWithApp.js'

vi.mock('../services/projectApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'alice', displayName: 'Alice' }) }))

describe('CreateProjectView', () => {
	let wrapper = null

	let router = null

	beforeEach(async () => {
		vi.resetAllMocks()
		fetchProjects.mockResolvedValue([])
		const mounted = await mountWithApp(CreateProjectView, { path: '/new' })
		wrapper = mounted.wrapper
		router = mounted.router
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
	})

	it('lists the current user as admin', () => {
		expect(wrapper.text()).toContain('Alice')
		expect(wrapper.text()).toContain('Admin')
	})

	it('creates the project with Nextcloud users and custom members and opens it', async () => {
		createProject.mockResolvedValue({ id: 1, title: 'Family', members: [] })
		await wrapper.find('input').setValue('Family')
		wrapper.findComponent(AddUserMember).vm.$emit('add', { userId: 'bob', displayName: 'Bob' })
		wrapper.findComponent(AddCustomMember).vm.$emit('add', 'Grandma')

		await wrapper.find('form').trigger('submit')
		await flushPromises()

		expect(createProject).toHaveBeenCalledWith({
			title: 'Family',
			members: [{ type: 'user', userId: 'bob' }, { type: 'custom', displayName: 'Grandma' }],
		})
		expect(router.currentRoute.value.fullPath).toBe('/projects/1/dashboard')
	})

	it('rejects a custom member name that is already used', async () => {
		wrapper.findComponent(AddCustomMember).vm.$emit('add', 'Grandma')
		wrapper.findComponent(AddCustomMember).vm.$emit('add', ' grandma ')
		await flushPromises()

		expect(wrapper.text()).toContain('There is already a member named grandma.')
		expect(wrapper.text().match(/Grandma/gi)).toHaveLength(2)
	})

	it('shows the error message of the server', async () => {
		createProject.mockRejectedValue({ response: { data: { message: 'Unknown user: bob' } } })
		await wrapper.find('input').setValue('Family')

		await wrapper.find('form').trigger('submit')
		await flushPromises()

		expect(wrapper.text()).toContain('Unknown user: bob')
	})
})

describe('CreateProjectView with existing household account books', () => {
	it('cancels to the first household account book even when opened directly', async () => {
		vi.resetAllMocks()
		fetchProjects.mockResolvedValue([{ id: 7, title: 'Family', members: [] }])
		const { wrapper, router } = await mountWithApp(CreateProjectView, { path: '/new' })

		await wrapper.findAll('button').find((button) => button.text() === 'Cancel').trigger('click')
		await flushPromises()

		expect(router.currentRoute.value.fullPath).toBe('/projects/7/dashboard')
		wrapper.unmount()
	})
})
