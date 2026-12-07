import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { addMember, removeMember, renameProject } from '../services/projectSettingsApi.js'
import { useProjectStore } from './projects.js'
import { useProjectSettingsStore } from './projectSettings.js'

vi.mock('../services/projectSettingsApi.js')

describe('project settings store', () => {
	let projectStore
	let settingsStore

	beforeEach(() => {
		setActivePinia(createPinia())
		vi.resetAllMocks()
		projectStore = useProjectStore()
		projectStore.projects = [{ id: 5, title: 'Family', members: [{ id: 1, userId: 'alice' }, { id: 2, userId: null }] }]
		settingsStore = useProjectSettingsStore()
	})

	it('updates the title in the project list', async () => {
		renameProject.mockResolvedValue({ id: 5, title: 'Holiday', members: [] })

		await settingsStore.changeTitle(5, 'Holiday')

		expect(projectStore.projectById(5).title).toBe('Holiday')
	})

	it('adds and removes members in the project list', async () => {
		addMember.mockResolvedValue({ id: 3, userId: 'bob' })
		removeMember.mockResolvedValue()

		await settingsStore.addProjectMember(5, { type: 'user', userId: 'bob' })
		await settingsStore.removeProjectMember(5, 2)

		expect(projectStore.projectById(5).members.map((member) => member.id)).toEqual([1, 3])
	})

	it('does not change the project list when the server rejects a change', async () => {
		removeMember.mockRejectedValue(new Error('forbidden'))

		await expect(settingsStore.removeProjectMember(5, 2)).rejects.toThrow('forbidden')

		expect(projectStore.projectById(5).members).toHaveLength(2)
	})
})
