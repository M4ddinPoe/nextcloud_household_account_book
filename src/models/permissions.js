const ROLE_ADMIN = 'admin'

/**
 * @param {{members: Array<{userId: string|null}>}} project household account book with members
 * @param {string} userId Nextcloud user id of the current user
 * @return {object|null} the member entry of the current user
 */
export function findMembership(project, userId) {
	return project.members.find((member) => member.userId === userId) ?? null
}

/**
 * Mirrors the server rule: admins edit everything, other members only their own entries.
 *
 * @param {{id: number, role: string}|null} membership member entry of the current user
 * @param {number|null} assignedMemberId member of the entry, null for shared entries
 */
export function canEditEntry(membership, assignedMemberId) {
	if (membership === null) {
		return false
	}
	return membership.role === ROLE_ADMIN || membership.id === assignedMemberId
}

/**
 * @param {{id: number, role: string}|null} membership member entry of the current user
 * @param {Array<{id: number}>} members all members of the household account book
 * @return {Array<object>} members the current user may assign entries to
 */
export function assignableMembers(membership, members) {
	return members.filter((member) => canEditEntry(membership, member.id))
}

/**
 * @param {{role: string}|null} membership member entry of the current user
 */
export function canAssignSharedEntries(membership) {
	return membership?.role === ROLE_ADMIN
}
