import { portionCents } from './fixedEntryPortions.js'

/**
 * Keeps the entries a member takes part in and adds the member's part.
 *
 * @param {Array<object>} entries fixed entries from the API
 * @param {number|null} memberId member to filter by, null keeps everything
 * @return {Array<object>} entries with portionCents, the part of the member (the full amount without filter)
 */
export function entriesWithPortion(entries, memberId) {
	if (memberId === null) {
		return entries.map((entry) => ({ ...entry, portionCents: entry.amountCents }))
	}
	return entries
		.map((entry) => ({ ...entry, portionCents: portionCents(entry, memberId) }))
		.filter((entry) => entry.portionCents > 0)
}
