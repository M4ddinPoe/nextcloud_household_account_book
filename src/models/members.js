const MEMBER_TYPE_USER = 'user'
const MEMBER_TYPE_CUSTOM = 'custom'
const ROLE_ADMIN = 'admin'

/**
 * @param {{uid: string, displayName: string|null}} currentUser the logged in user who creates the project
 */
export function createAdminDraft(currentUser) {
	return createUserDraft(currentUser.uid, currentUser.displayName ?? currentUser.uid, true)
}

/**
 * @param {string} userId Nextcloud user id
 * @param {string} displayName name shown in the member list
 * @param {boolean} isAdmin whether the member administrates the project
 */
export function createUserDraft(userId, displayName, isAdmin = false) {
	return { key: `user:${userId}`, type: MEMBER_TYPE_USER, userId, displayName, isAdmin }
}

/**
 * @param {string} name name of a member without Nextcloud account
 */
export function createCustomDraft(name) {
	return { key: `custom:${crypto.randomUUID()}`, type: MEMBER_TYPE_CUSTOM, userId: null, displayName: name.trim(), isAdmin: false }
}

/**
 * @param {Array<object>} drafts members of the project to create
 * @param {string} userId Nextcloud user id
 */
export function containsUser(drafts, userId) {
	return drafts.some((draft) => draft.userId === userId)
}

/**
 * Compares names ignoring case and surrounding spaces, like the server does.
 *
 * @param {Array<object>} drafts members of the project to create
 * @param {string} name name of a custom member
 */
export function containsCustomName(drafts, name) {
	const nameKey = name.trim().toLowerCase()
	return drafts.some((draft) => draft.type === MEMBER_TYPE_CUSTOM && draft.displayName.toLowerCase() === nameKey)
}

/**
 * Converts drafts into the request format of the API. The admin is added by the server.
 *
 * @param {Array<object>} drafts members of the project to create
 */
export function toMemberRequests(drafts) {
	return drafts
		.filter((draft) => !draft.isAdmin)
		.map((draft) => draft.type === MEMBER_TYPE_USER
			? { type: MEMBER_TYPE_USER, userId: draft.userId }
			: { type: MEMBER_TYPE_CUSTOM, displayName: draft.displayName })
}

/**
 * @param {{id: number, userId: string|null, displayName: string, role: string}} member member as returned by the API
 */
export function fromProjectMember(member) {
	return {
		key: `member:${member.id}`,
		type: member.userId === null ? MEMBER_TYPE_CUSTOM : MEMBER_TYPE_USER,
		userId: member.userId,
		displayName: member.displayName,
		isAdmin: member.role === ROLE_ADMIN,
	}
}
