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

	it('has no first project when the user has none', async () => {
		fetchProjects.mockResolvedValue([])
		const store = useProjectStore()

		await store.loadProjects()

		expect(store.hasLoaded).toBe(true)
		expect(store.firstProject).toBeNull()
	})

	it('finds projects by id', async () => {
		fetchProjects.mockResolvedValue([{ id: 1, title: 'Family', members: [] }, { id: 2, title: 'Holiday', members: [] }])
		const store = useProjectStore()

		await store.loadProjects()

		expect(store.firstProject.title).toBe('Family')
		expect(store.projectById(2).title).toBe('Holiday')
		expect(store.projectById(3)).toBeNull()
	})

	it('remembers when loading fails', async () => {
		fetchProjects.mockRejectedValue(new Error('network'))
		const store = useProjectStore()

		await store.loadProjects()

		expect(store.hasLoaded).toBe(true)
		expect(store.hasLoadError).toBe(true)
	})

	it('adds a created project', async () => {
		createProject.mockResolvedValue({ id: 3, title: 'Family', members: [] })
		const store = useProjectStore()

		await store.addProject({ title: 'Family', members: [] })

		expect(createProject).toHaveBeenCalledWith({ title: 'Family', members: [] })
		expect(store.projectById(3).title).toBe('Family')
	})
})
