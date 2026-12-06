import axios from '@nextcloud/axios'
import { generateOcsUrl } from '@nextcloud/router'

const SHARE_TYPE_USER = 0
const MAXIMUM_RESULTS = 10

/**
 * @param {string} searchTerm part of the user id, display name or email
 * @return {Promise<Array<{id: string, user: string, displayName: string}>>} matching Nextcloud users
 */
export async function searchUsers(searchTerm) {
	const response = await axios.get(generateOcsUrl('core/autocomplete/get'), {
		params: { search: searchTerm, itemType: ' ', itemId: ' ', shareTypes: [SHARE_TYPE_USER], limit: MAXIMUM_RESULTS },
	})
	return response.data.ocs.data.map((user) => ({
		id: user.id,
		user: user.id,
		displayName: user.label,
	}))
}
