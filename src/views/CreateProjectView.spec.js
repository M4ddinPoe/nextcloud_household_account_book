import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import AddCustomMember from '../components/AddCustomMember.vue'
import AddUserMember from '../components/AddUserMember.vue'
import CreateProjectView from './CreateProjectView.vue'
import { createProject } from '../services/projectApi.js'

vi.mock('../services/projectApi.js')
vi.mock('@nextcloud/auth', () => ({ getCurrentUser: () => ({ uid: 'alice', displayName: 'Alice' }) }))

describe('CreateProjectView', () => {
	let wrapper = null

	beforeEach(() => {
		vi.resetAllMocks()
		wrapper = mount(CreateProjectView, { attachTo: document.body, global: { plugins: [createPinia()] } })
	})

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
	})

	it('lists the current user as admin', () => {
		expect(wrapper.text()).toContain('Alice')
		expect(wrapper.text()).toContain('Admin')
	})

	it('creates the project with Nextcloud users and custom members', async () => {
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
