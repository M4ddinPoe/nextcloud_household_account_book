import { describe, expect, it } from 'vitest'
import { firstDayOf, monthOf, monthsEndingWith, shiftMonth } from './months.js'

describe('months', () => {
	it('takes the month of a date', () => {
		expect(monthOf('2026-12-08')).toBe('2026-12')
	})

	it('shifts months across year boundaries', () => {
		expect(shiftMonth('2026-12', 1)).toBe('2027-01')
		expect(shiftMonth('2026-01', -1)).toBe('2025-12')
		expect(shiftMonth('2026-03', -14)).toBe('2025-01')
	})

	it('lists the months up to the last one, oldest first', () => {
		expect(monthsEndingWith('2026-02', 4)).toEqual(['2025-11', '2025-12', '2026-01', '2026-02'])
	})

	it('names the first day of a month', () => {
		expect(firstDayOf('2026-07')).toBe('2026-07-01')
	})
})
