import { getCanonicalLocale } from '@nextcloud/l10n'

const CURRENCY = 'EUR'
// German notation: optional thousands dots in groups of three, optional decimal comma, e.g. "1.234,56" or "2.500".
const GERMAN_AMOUNT_PATTERN = /^(\d+|\d{1,3}(\.\d{3})+)(,\d{1,2})?$/
// Dot as decimal separator with one or two decimals, e.g. "1234.56" or "12.5".
const DOT_DECIMAL_AMOUNT_PATTERN = /^\d+(\.\d{1,2})?$/

/**
 * Parses amounts into cents. A dot followed by exactly three digits is read as thousands
 * separator ("2.500" = 2500 €), a dot followed by one or two digits as decimal separator ("12.50").
 *
 * @param {string} text amount as typed by the user
 * @return {number|null} amount in cents, null if the text is no valid positive amount
 */
export function parseAmountToCents(text) {
	const compactText = text.replace(/\s/g, '')
	if (GERMAN_AMOUNT_PATTERN.test(compactText)) {
		return toCents(compactText.replace(/\./g, '').replace(',', '.'))
	}
	if (DOT_DECIMAL_AMOUNT_PATTERN.test(compactText)) {
		return toCents(compactText)
	}
	return null
}

/**
 * @param {string} decimalText amount with a dot as decimal separator
 */
function toCents(decimalText) {
	return Math.round(Number(decimalText) * 100)
}

/**
 * @param {number} cents amount in whole cents
 * @return {string} amount formatted as currency in the user's locale
 */
export function formatCents(cents) {
	return new Intl.NumberFormat(getCanonicalLocale(), { style: 'currency', currency: CURRENCY }).format(cents / 100)
}

/**
 * @param {number} cents amount in cents
 * @return {string} amount for an input field, e.g. "12,50"
 */
export function centsToInputText(cents) {
	return (cents / 100).toFixed(2).replace('.', ',')
}

/**
 * @param {number} cents amount in whole cents
 * @return {string} amount in whole currency units for chart axes, e.g. "1.200 €"
 */
export function formatWholeCurrency(cents) {
	return new Intl.NumberFormat(getCanonicalLocale(), { style: 'currency', currency: CURRENCY, maximumFractionDigits: 0 }).format(cents / 100)
}
