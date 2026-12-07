import { defineStore } from 'pinia'
import { addMember, removeMember, renameProject } from '../services/projectSettingsApi.js'
import { useProjectStore } from './projects.js'

/**
 * Changes title and members of a household account book. The project list itself
 * is only changed through the project store.
 */
export const useProjectSettingsStore = defineStore('projectSettings', () => {
	const projectStore = useProjectStore()

	/**
	 * @param {number} projectId household account book
	 * @param {(project: object) => object} applyChange creates the changed copy of the project
	 */
	function updateProject(projectId, applyChange) {
		projectStore.replaceProject(applyChange(projectStore.projectById(projectId)))
	}

	/**
	 * @param {number} projectId household account book
	 * @param {string} title new title
	 */
	async function changeTitle(projectId, title) {
		const changedProject = await renameProject(projectId, title)
		updateProject(projectId, (project) => ({ ...project, title: changedProject.title }))
	}

	/**
	 * @param {number} projectId household account book
	 * @param {object} memberRequest Nextcloud user or custom member
	 */
	async function addProjectMember(projectId, memberRequest) {
		const member = await addMember(projectId, memberRequest)
		updateProject(projectId, (project) => ({ ...project, members: [...project.members, member] }))
	}

	/**
	 * @param {number} projectId household account book
	 * @param {number} memberId member to remove
	 */
	async function removeProjectMember(projectId, memberId) {
		await removeMember(projectId, memberId)
		updateProject(projectId, (project) => ({ ...project, members: project.members.filter((member) => member.id !== memberId) }))
	}

	return { changeTitle, addProjectMember, removeProjectMember }
})
