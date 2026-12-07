export const SPLIT_EQUAL = 'equal'
export const SPLIT_PERCENTAGE = 'percentage'
export const FULL_BASIS_POINTS = 10000

// Up to three digits before and two after a comma or dot, e.g. "50", "33,33" or "12.5".
const PERCENT_PATTERN = /^\d{1,3}([.,]\d{1,2})?$/

/**
 * Divides whole cents by weight without losing a cent: everyone gets the rounded down
 * part, the remaining cents go to the largest remainders, ties to the earlier entry.
 *
 * @param {number} amountCents amount to divide
 * @param {Array<{memberId: number, weight: number}>} weights positive weight per member
 * @return {Array<{memberId: number, cents: number}>} cents per member in the given order
 */
export function allocateCents(amountCents, weights) {
	const totalWeight = weights.reduce((sum, entry) => sum + entry.weight, 0)
	if (totalWeight === 0) {
		return weights.map(({ memberId }) => ({ memberId, cents: 0 }))
	}
	const parts = weights.map(({ memberId, weight }, index) => {
		const exactNumerator = amountCents * weight
		return { memberId, index, cents: Math.floor(exactNumerator / totalWeight), remainder: exactNumerator % totalWeight }
	})
	let leftoverCents = amountCents - parts.reduce((sum, part) => sum + part.cents, 0)
	const byRemainder = [...parts].sort((first, second) => second.remainder - first.remainder || first.index - second.index)
	for (const part of byRemainder) {
		if (leftoverCents === 0) {
			break
		}
		part.cents += 1
		leftoverCents -= 1
	}
	return parts.map(({ memberId, cents }) => ({ memberId, cents }))
}

/**
 * @param {{amountCents: number, splitMode: string, shares: Array<{memberId: number, basisPoints: number|null}>}} expense expense from the API
 * @return {Array<{memberId: number, cents: number}>} part of every participant in cents
 */
export function shareCentsOf(expense) {
	const weights = expense.shares.map((share) => ({
		memberId: share.memberId,
		weight: expense.splitMode === SPLIT_PERCENTAGE ? share.basisPoints ?? 0 : 1,
	}))
	return allocateCents(expense.amountCents, weights)
}

/**
 * @param {string} text percentage as typed by the user, e.g. "33,33"
 * @return {number|null} basis points (1 % = 100), null if the text is no percentage between 0 and 100
 */
export function parsePercentToBasisPoints(text) {
	const compactText = text.replace(/\s/g, '').replace(/%$/, '')
	if (!PERCENT_PATTERN.test(compactText)) {
		return null
	}
	const basisPoints = Math.round(Number(compactText.replace(',', '.')) * 100)
	return basisPoints <= FULL_BASIS_POINTS ? basisPoints : null
}

/**
 * @param {number} basisPoints part in basis points
 * @return {string} percentage for an input field, e.g. "50" or "33,33"
 */
export function basisPointsToInputText(basisPoints) {
	return basisPoints % 100 === 0 ? String(basisPoints / 100) : (basisPoints / 100).toFixed(2).replace('.', ',')
}
