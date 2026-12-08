import { getCanonicalLocale } from '@nextcloud/l10n'
import { parseIsoDate } from './period.js'

/**
 * @param {Intl.DateTimeFormatOptions} options parts of the date to show
 * @param {string} isoDate date as "YYYY-MM-DD"
 */
function format(options, isoDate) {
	return new Intl.DateTimeFormat(getCanonicalLocale(), { ...options, timeZone: 'UTC' }).format(parseIsoDate(isoDate))
}

/**
 * @param {string} isoDate date as "YYYY-MM-DD"
 * @return {string} e.g. "07.12.2026"
 */
export function formatDay(isoDate) {
	return format({ day: '2-digit', month: '2-digit', year: 'numeric' }, isoDate)
}

/**
 * @param {string} isoDate any day of the month as "YYYY-MM-DD"
 * @return {string} e.g. "December 2026"
 */
export function formatMonth(isoDate) {
	return format({ month: 'long', year: 'numeric' }, isoDate)
}

/**
 * @param {string} start first day as "YYYY-MM-DD"
 * @param {string} end last day as "YYYY-MM-DD"
 * @return {string} e.g. "30.11. – 06.12.2026"
 */
export function formatDayRange(start, end) {
	return `${format({ day: '2-digit', month: '2-digit' }, start)} – ${formatDay(end)}`
}

/**
 * @param {string} isoDate any day of the month as "YYYY-MM-DD"
 * @return {string} e.g. "Dec 26", short enough for a chart axis
 */
export function formatShortMonth(isoDate) {
	return format({ month: 'short', year: '2-digit' }, isoDate)
}
