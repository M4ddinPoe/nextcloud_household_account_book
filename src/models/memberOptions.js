import { assignableMembers } from './permissions.js'

/**
 * Members the current user may assign an entry to, as dropdown options.
 *
 * @param {object|null} membership member entry of the current user
 * @param {Array<{id: number, displayName: string}>} members all members of the household account book
 * @return {Array<{id: number, label: string}>} options
 */
export function memberOptions(membership, members) {
	return assignableMembers(membership, members).map((member) => ({ id: member.id, label: member.displayName }))
}

/**
 * @param {Array<{id: number}>} options available member options
 * @param {number|null|undefined} memberId member of an existing entry, null or undefined without one
 * @param {object|null} membership member entry of the current user, preselected without a member
 */
export function initialMemberOption(options, memberId, membership) {
	const wantedId = memberId ?? membership?.id
	return options.find((option) => option.id === wantedId) ?? options[0] ?? null
}
