// Categorical palette validated for color vision deficiencies, stepped separately for light and dark surfaces.
// The order is part of the validation: assign slots in this order, never cycle past the end.
const LIGHT_SLOTS = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647']
const DARK_SLOTS = ['#338ced', '#e76624', '#00a888', '#d28e05', '#e24d8b', '#0aac23', '#9887ef', '#eb6263']
const LIGHT_NEUTRAL = '#8f8f8f'
const DARK_NEUTRAL = '#7a7a7a'

export const SLOT_COUNT = LIGHT_SLOTS.length

/**
 * @param {number} slot palette position, starting at 0
 * @param {boolean} isDark whether the dark theme is active
 * @return {string} color of the slot, the neutral gray for slots past the palette
 */
export function slotColor(slot, isDark) {
	const slots = isDark ? DARK_SLOTS : LIGHT_SLOTS
	return slots[slot] ?? neutralColor(isDark)
}

/**
 * @param {boolean} isDark whether the dark theme is active
 * @return {string} gray for "shared" and "other", which are no entity of their own
 */
export function neutralColor(isDark) {
	return isDark ? DARK_NEUTRAL : LIGHT_NEUTRAL
}

/**
 * Gives every selected key a palette slot. Keys that stay selected keep their slot, so their color never
 * changes when others are added or removed; new keys take the lowest free slot.
 *
 * @param {Map<(number|string), number>} previousSlots slot per key from the last selection
 * @param {Array<(number|string)>} selectedKeys keys to color, at most SLOT_COUNT
 * @return {Map<(number|string), number>} slot per selected key
 */
export function assignSlots(previousSlots, selectedKeys) {
	const slots = new Map(selectedKeys.filter((key) => previousSlots.has(key)).map((key) => [key, previousSlots.get(key)]))
	const usedSlots = new Set(slots.values())
	let nextSlot = 0
	for (const key of selectedKeys) {
		if (slots.has(key)) {
			continue
		}
		while (usedSlots.has(nextSlot)) {
			nextSlot++
		}
		slots.set(key, nextSlot)
		usedSlots.add(nextSlot)
	}
	return slots
}
