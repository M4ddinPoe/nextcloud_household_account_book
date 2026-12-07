export const PERIOD_WEEK = 'week'
export const PERIOD_MONTH = 'month'
export const PERIOD_YEAR = 'year'

const MILLISECONDS_PER_DAY = 24 * 60 * 60 * 1000

// Dates are handled as "YYYY-MM-DD" strings and calculated in UTC, so time zones and daylight saving never shift a day.

/**
 * @param {string} isoDate date as "YYYY-MM-DD"
 * @return {Date} midnight UTC of that day
 */
export function parseIsoDate(isoDate) {
	const [year, month, day] = isoDate.split('-').map(Number)
	return new Date(Date.UTC(year, month - 1, day))
}

/**
 * @param {Date} date day at midnight UTC
 * @return {string} date as "YYYY-MM-DD"
 */
export function toIsoDate(date) {
	return date.toISOString().slice(0, 10)
}

/**
 * @param {Date} date point in time, today by default
 * @return {string} the day of that point in the user's time zone as "YYYY-MM-DD"
 */
export function localIsoDate(date = new Date()) {
	return toIsoDate(new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate())))
}

/**
 * @param {string} isoDate date as "YYYY-MM-DD"
 * @return {Date} local midnight of that day, as date pickers expect it
 */
export function toLocalDate(isoDate) {
	const [year, month, day] = isoDate.split('-').map(Number)
	return new Date(year, month - 1, day)
}

/**
 * @param {Date} date day at midnight UTC
 * @param {number} days days to add, may be negative
 */
function addDays(date, days) {
	return new Date(date.getTime() + days * MILLISECONDS_PER_DAY)
}

/**
 * @param {string} type PERIOD_WEEK, PERIOD_MONTH or PERIOD_YEAR
 * @param {Date} day any day of the wanted period at midnight UTC
 * @return {{start: Date, end: Date}} first and last day of the period
 */
function boundsOf(type, day) {
	if (type === PERIOD_WEEK) {
		const daysSinceMonday = (day.getUTCDay() + 6) % 7
		const start = addDays(day, -daysSinceMonday)
		return { start, end: addDays(start, 6) }
	}
	if (type === PERIOD_MONTH) {
		return {
			start: new Date(Date.UTC(day.getUTCFullYear(), day.getUTCMonth(), 1)),
			end: new Date(Date.UTC(day.getUTCFullYear(), day.getUTCMonth() + 1, 0)),
		}
	}
	return { start: new Date(Date.UTC(day.getUTCFullYear(), 0, 1)), end: new Date(Date.UTC(day.getUTCFullYear(), 11, 31)) }
}

/**
 * Weeks start on Monday.
 *
 * @param {string} type PERIOD_WEEK, PERIOD_MONTH or PERIOD_YEAR
 * @param {string} isoDate any day of the wanted period as "YYYY-MM-DD"
 * @return {{type: string, start: string, end: string}} the period with its first and last day
 */
export function periodContaining(type, isoDate) {
	const { start, end } = boundsOf(type, parseIsoDate(isoDate))
	return { type, start: toIsoDate(start), end: toIsoDate(end) }
}

/**
 * @param {{type: string, start: string, end: string}} period current period
 * @param {number} steps 1 for the next period, -1 for the previous one
 */
export function shiftPeriod(period, steps) {
	const day = parseIsoDate(steps > 0 ? period.end : period.start)
	return periodContaining(period.type, toIsoDate(addDays(day, steps > 0 ? 1 : -1)))
}

/**
 * @param {{start: string, end: string}} period period with first and last day
 * @param {string} isoDate date as "YYYY-MM-DD"
 */
export function isInPeriod(period, isoDate) {
	return isoDate >= period.start && isoDate <= period.end
}

/**
 * @param {string} isoDate any day of the week as "YYYY-MM-DD"
 * @return {number} ISO 8601 week number; week 1 contains the first Thursday of the year
 */
export function isoWeekNumber(isoDate) {
	const day = parseIsoDate(isoDate)
	const thursday = addDays(day, 3 - ((day.getUTCDay() + 6) % 7))
	const firstOfYear = new Date(Date.UTC(thursday.getUTCFullYear(), 0, 1))
	return Math.floor((thursday - firstOfYear) / MILLISECONDS_PER_DAY / 7) + 1
}
