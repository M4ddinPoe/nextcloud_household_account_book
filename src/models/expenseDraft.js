import { allocateCents, basisPointsToInputText, FULL_BASIS_POINTS, parsePercentToBasisPoints, SPLIT_EQUAL, SPLIT_PERCENTAGE } from './expenseShares.js'

export const SHARE_ERROR_NO_PARTICIPANTS = 'no-participants'
export const SHARE_ERROR_INVALID_PERCENT = 'invalid-percent'
export const SHARE_ERROR_PERCENT_SUM = 'percent-sum'

/**
 * Editable state of who shares an expense. Without given shares the expense is shared equally by all members.
 *
 * @param {{splitMode?: string, shares?: Array<{memberId: number, basisPoints: number|null}>}|null} expense existing expense or suggested values, null for a new one
 * @param {Array<{id: number, displayName: string}>} members all members of the household account book
 * @return {{isUnequal: boolean, participants: Array<{memberId: number, name: string, isSelected: boolean, percentText: string}>}} draft
 */
export function createShareDraft(expense, members) {
	const shares = new Map((expense?.shares ?? members.map((member) => ({ memberId: member.id, basisPoints: null })))
		.map((share) => [share.memberId, share]))
	const draft = {
		isUnequal: expense?.splitMode === SPLIT_PERCENTAGE,
		participants: members.map((member) => ({
			memberId: member.id,
			name: member.displayName,
			isSelected: shares.has(member.id),
			percentText: basisPointsToInputText(shares.get(member.id)?.basisPoints ?? 0),
		})),
	}
	return draft.isUnequal ? draft : distributeEvenly(draft)
}

/**
 * Gives every selected participant the same percentage and all others zero.
 *
 * @param {object} draft result of createShareDraft
 */
export function distributeEvenly(draft) {
	const selected = draft.participants.filter((participant) => participant.isSelected)
	const evenParts = new Map(allocateCents(FULL_BASIS_POINTS, selected.map(({ memberId }) => ({ memberId, weight: 1 })))
		.map(({ memberId, cents }) => [memberId, cents]))
	return {
		...draft,
		participants: draft.participants.map((participant) => ({
			...participant,
			percentText: basisPointsToInputText(evenParts.get(participant.memberId) ?? 0),
		})),
	}
}

/**
 * @param {object} draft share draft
 * @return {{splitMode: string, shares: Array<{memberId: number, basisPoints: number|null}>}|{error: string}} request values or an error code
 */
export function toSharesRequest(draft) {
	const selected = draft.participants.filter((participant) => participant.isSelected)
	if (selected.length === 0) {
		return { error: SHARE_ERROR_NO_PARTICIPANTS }
	}
	if (!draft.isUnequal) {
		return { splitMode: SPLIT_EQUAL, shares: selected.map(({ memberId }) => ({ memberId, basisPoints: null })) }
	}
	const shares = selected.map(({ memberId, percentText }) => ({ memberId, basisPoints: parsePercentToBasisPoints(percentText) }))
	if (shares.some((share) => share.basisPoints === null || share.basisPoints === 0)) {
		return { error: SHARE_ERROR_INVALID_PERCENT }
	}
	if (shares.reduce((sum, share) => sum + share.basisPoints, 0) !== FULL_BASIS_POINTS) {
		return { error: SHARE_ERROR_PERCENT_SUM }
	}
	return { splitMode: SPLIT_PERCENTAGE, shares }
}

/**
 * @param {object} draft share draft
 * @return {number|null} sum of all valid percentages of selected participants in basis points
 */
export function selectedBasisPoints(draft) {
	return draft.participants
		.filter((participant) => participant.isSelected)
		.reduce((sum, participant) => sum + (parsePercentToBasisPoints(participant.percentText) ?? 0), 0)
}

/**
 * @param {object} draft share draft
 * @param {number|null} amountCents entered amount, null while invalid
 * @return {Map<number, number>} preview of the part in cents per selected member
 */
export function previewCents(draft, amountCents) {
	const selected = draft.participants.filter((participant) => participant.isSelected)
	const weights = selected.map(({ memberId, percentText }) => ({
		memberId,
		weight: draft.isUnequal ? parsePercentToBasisPoints(percentText) ?? 0 : 1,
	}))
	return new Map(allocateCents(amountCents ?? 0, weights).map(({ memberId, cents }) => [memberId, cents]))
}
