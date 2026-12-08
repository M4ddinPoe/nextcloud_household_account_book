// Months are handled as "YYYY-MM" strings, which sort and compare like the dates they stand for.

/**
 * @param {string} isoDate date as "YYYY-MM-DD"
 * @return {string} its month as "YYYY-MM"
 */
export function monthOf(isoDate) {
	return isoDate.slice(0, 7)
}

/**
 * @param {string} month month as "YYYY-MM"
 * @param {number} steps months to add, may be negative
 * @return {string} the shifted month as "YYYY-MM"
 */
export function shiftMonth(month, steps) {
	const [year, monthNumber] = month.split('-').map(Number)
	const monthIndex = year * 12 + (monthNumber - 1) + steps
	const shiftedYear = Math.floor(monthIndex / 12)
	return `${shiftedYear}-${String((monthIndex % 12) + 1).padStart(2, '0')}`
}

/**
 * @param {string} lastMonth last month of the range as "YYYY-MM"
 * @param {number} count number of months
 * @return {Array<string>} the months up to and including lastMonth, oldest first
 */
export function monthsEndingWith(lastMonth, count) {
	return Array.from({ length: count }, (_, index) => shiftMonth(lastMonth, index - count + 1))
}

/**
 * @param {string} month month as "YYYY-MM"
 * @return {string} its first day as "YYYY-MM-DD", e.g. for formatting
 */
export function firstDayOf(month) {
	return `${month}-01`
}
