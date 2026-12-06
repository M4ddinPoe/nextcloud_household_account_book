import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createProject, fetchProjects } from '../services/projectApi.js'
import { useProjectStore } from './projects.js'

vi.mock('../services/projectApi.js')

describe('project store', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		vi.resetAllMocks()
	})

	it('has no active project when the user has none', async () => {
		fetchProjects.mockResolvedValue([])
		const store = useProjectStore()

		await store.loadProjects()

		expect(store.hasLoaded).toBe(true)
		expect(store.activeProject).toBeNull()
	})

	it('uses the first project as active project', async () => {
		fetchProjects.mockResolvedValue([{ id: 1, title: 'Family', members: [] }, { id: 2, title: 'Holiday', members: [] }])
		const store = useProjectStore()

		await store.loadProjects()

		expect(store.activeProject.title).toBe('Family')
	})

	it('remembers when loading fails', async () => {
		fetchProjects.mockRejectedValue(new Error('network'))
		const store = useProjectStore()

		await store.loadProjects()

		expect(store.hasLoaded).toBe(true)
		expect(store.hasLoadError).toBe(true)
	})

	it('adds a created project and makes it active', async () => {
		createProject.mockResolvedValue({ id: 3, title: 'Family', members: [] })
		const store = useProjectStore()

		await store.addProject({ title: 'Family', members: [] })

		expect(createProject).toHaveBeenCalledWith({ title: 'Family', members: [] })
		expect(store.activeProject.id).toBe(3)
	})
})
