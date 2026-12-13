import { basisPointsToInputText, SPLIT_PERCENTAGE } from './expenseShares.js'

/**
 * @param {{splitMode: string|null, shares: Array<{memberId: number, basisPoints: number|null}>}} entry expense or fixed entry
 * @param {Array<{id: number, displayName: string}>} members members of the household account book
 * @return {string} names of the participants, with percentages for percentage splits
 */
export function participantsText(entry, members) {
	const nameOf = (memberId) => members.find((member) => member.id === memberId)?.displayName ?? ''
	return entry.shares
		.map((share) => entry.splitMode === SPLIT_PERCENTAGE
			? `${nameOf(share.memberId)} (${basisPointsToInputText(share.basisPoints)} %)`
			: nameOf(share.memberId))
		.join(', ')
}
