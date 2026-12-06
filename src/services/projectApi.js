import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/**
 *
 */
function projectsUrl() {
	return generateUrl('/apps/household_account_book/api/projects')
}

/**
 * @return {Promise<Array<object>>} household account books of the current user including their members
 */
export async function fetchProjects() {
	const response = await axios.get(projectsUrl())
	return response.data
}

/**
 * @param {{title: string, members: Array<object>}} project title and additional members, the current user is added as admin by the server
 * @return {Promise<object>} the created household account book
 */
export async function createProject(project) {
	const response = await axios.post(projectsUrl(), project)
	return response.data
}
