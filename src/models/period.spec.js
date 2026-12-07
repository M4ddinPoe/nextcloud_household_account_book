import { describe, expect, it } from 'vitest'
import { isInPeriod, isoWeekNumber, localIsoDate, PERIOD_MONTH, PERIOD_WEEK, PERIOD_YEAR, periodContaining, shiftPeriod } from './period.js'

describe('period', () => {
	it('starts weeks on Monday', () => {
		expect(periodContaining(PERIOD_WEEK, '2026-12-07')).toEqual({ type: PERIOD_WEEK, start: '2026-12-07', end: '2026-12-13' })
		expect(periodContaining(PERIOD_WEEK, '2026-12-13')).toEqual({ type: PERIOD_WEEK, start: '2026-12-07', end: '2026-12-13' })
	})

	it('covers whole months including leap days', () => {
		expect(periodContaining(PERIOD_MONTH, '2028-02-10')).toEqual({ type: PERIOD_MONTH, start: '2028-02-01', end: '2028-02-29' })
	})

	it('covers whole years', () => {
		expect(periodContaining(PERIOD_YEAR, '2026-06-15')).toEqual({ type: PERIOD_YEAR, start: '2026-01-01', end: '2026-12-31' })
	})

	it('moves to the next and previous period across year boundaries', () => {
		const december = periodContaining(PERIOD_MONTH, '2026-12-07')

		expect(shiftPeriod(december, 1)).toEqual({ type: PERIOD_MONTH, start: '2027-01-01', end: '2027-01-31' })
		expect(shiftPeriod(december, -1).start).toBe('2026-11-01')
		expect(shiftPeriod(periodContaining(PERIOD_WEEK, '2026-12-30'), 1).start).toBe('2027-01-04')
	})

	it('includes first and last day', () => {
		const period = periodContaining(PERIOD_MONTH, '2026-12-07')

		expect(isInPeriod(period, '2026-12-01')).toBe(true)
		expect(isInPeriod(period, '2026-12-31')).toBe(true)
		expect(isInPeriod(period, '2027-01-01')).toBe(false)
	})

	it('numbers weeks according to ISO 8601', () => {
		expect(isoWeekNumber('2026-12-07')).toBe(50)
		expect(isoWeekNumber('2027-01-01')).toBe(53)
		expect(isoWeekNumber('2027-01-04')).toBe(1)
	})

	it('takes today from the local calendar day', () => {
		expect(localIsoDate(new Date(2026, 11, 7, 23, 30))).toBe('2026-12-07')
	})
})
