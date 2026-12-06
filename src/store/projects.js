import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { createProject, fetchProjects } from '../services/projectApi.js'

export const useProjectStore = defineStore('projects', () => {
	const projects = ref([])
	const hasLoaded = ref(false)
	const hasLoadError = ref(false)
	const activeProject = computed(() => projects.value[0] ?? null)

	/**
	 * Loads all household account books the current user is a member of.
	 */
	async function loadProjects() {
		hasLoadError.value = false
		try {
			projects.value = await fetchProjects()
		} catch {
			hasLoadError.value = true
		} finally {
			hasLoaded.value = true
		}
	}

	/**
	 * @param {{title: string, members: Array<object>}} project title and additional members
	 */
	async function addProject(project) {
		const createdProject = await createProject(project)
		projects.value.push(createdProject)
		return createdProject
	}

	return { projects, hasLoaded, hasLoadError, activeProject, loadProjects, addProject }
})
