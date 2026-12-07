import { assignableMembers, canAssignSharedEntries } from './permissions.js'

export const SHARED_OPTION_ID = 'shared'

/**
 * Members the current user may assign an entry to, as dropdown options.
 *
 * @param {object|null} membership member entry of the current user
 * @param {Array<{id: number, displayName: string}>} members all members of the household account book
 * @param {string} sharedLabel label of the option for shared entries
 */
export function memberOptions(membership, members, sharedLabel) {
	const options = assignableMembers(membership, members).map((member) => ({ id: member.id, label: member.displayName }))
	if (canAssignSharedEntries(membership)) {
		options.push({ id: SHARED_OPTION_ID, label: sharedLabel })
	}
	return options
}

/**
 * @param {Array<{id: number|string}>} options available member options
 * @param {number|null|undefined} memberId member of an existing entry, undefined for a new entry
 * @param {object|null} membership member entry of the current user, preselected for new entries
 */
export function initialMemberOption(options, memberId, membership) {
	const preferredId = memberId === undefined ? membership?.id : memberId
	const wantedId = preferredId === null ? SHARED_OPTION_ID : preferredId
	return options.find((option) => option.id === wantedId) ?? options[0] ?? null
}

/**
 * @param {{id: number|string}|null} option chosen dropdown option
 * @return {number|null} member id for the API, null for shared entries
 */
export function memberIdOfOption(option) {
	return option === null || option.id === SHARED_OPTION_ID ? null : option.id
}
