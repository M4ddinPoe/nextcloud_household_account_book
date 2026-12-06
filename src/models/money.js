import { getCanonicalLocale } from '@nextcloud/l10n'

const CURRENCY = 'EUR'
const AMOUNT_PATTERN = /^\d+(\.\d{1,2})?$/

/**
 * Parses amounts like "12", "12,5", "1.234,56" or "1234.56" into cents.
 *
 * @param {string} text amount as typed by the user
 * @return {number|null} amount in cents, null if the text is no valid positive amount
 */
export function parseAmountToCents(text) {
	const compactText = text.replace(/\s/g, '')
	const normalizedText = compactText.includes(',')
		? compactText.replace(/\./g, '').replace(',', '.')
		: compactText
	if (!AMOUNT_PATTERN.test(normalizedText)) {
		return null
	}
	return Math.round(Number(normalizedText) * 100)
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
