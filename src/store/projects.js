import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { createProject, fetchProjects } from '../services/projectApi.js'

export const useProjectStore = defineStore('projects', () => {
	const projects = ref([])
	const hasLoaded = ref(false)
	const hasLoadError = ref(false)
	const firstProject = computed(() => projects.value[0] ?? null)

	/**
	 * @param {number} projectId household account book
	 */
	function projectById(projectId) {
		return projects.value.find((project) => project.id === projectId) ?? null
	}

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

	/**
	 * @param {{id: number}} changedProject project that replaces the one with the same id
	 */
	function replaceProject(changedProject) {
		projects.value = projects.value.map((project) => project.id === changedProject.id ? changedProject : project)
	}

	return { projects, hasLoaded, hasLoadError, firstProject, projectById, loadProjects, addProject, replaceProject }
})
