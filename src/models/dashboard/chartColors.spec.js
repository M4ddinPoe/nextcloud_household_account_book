import { describe, expect, it } from 'vitest'
import { assignSlots, neutralColor, slotColor } from './chartColors.js'

describe('chart colors', () => {
	it('uses the stepped palette of the active theme and gray past its end', () => {
		expect(slotColor(0, false)).toBe('#257de0')
		expect(slotColor(0, true)).toBe('#338ced')
		expect(slotColor(8, false)).toBe(neutralColor(false))
	})

	it('assigns slots in palette order', () => {
		expect([...assignSlots(new Map(), ['a', 'b', 'c'])]).toEqual([['a', 0], ['b', 1], ['c', 2]])
	})

	it('keeps the slot of categories that stay selected and fills gaps with new ones', () => {
		const previous = new Map([['a', 0], ['b', 1], ['c', 2]])

		expect([...assignSlots(previous, ['c', 'd', 'a'])]).toEqual([['c', 2], ['a', 0], ['d', 1]])
	})
})
