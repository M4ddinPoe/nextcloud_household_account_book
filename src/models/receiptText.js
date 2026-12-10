const AMOUNT_PATTERN = /(-?\d{1,6})\s?[,.]\s?(\d{2})(?!\d)/g
const DATE_PATTERNS = [
	{ pattern: /\b(\d{1,2})[./](\d{1,2})[./](\d{4}|\d{2})\b/, order: ['day', 'month', 'year'] },
	{ pattern: /\b(\d{4})-(\d{2})-(\d{2})\b/, order: ['year', 'month', 'day'] },
]
const TOTAL_KEYWORDS = /\b(summe|gesamt\w*|zu zahlen|endbetrag|total|betrag)\b/i
const NO_TOTAL_KEYWORDS = /(zwischensumme|mwst|ust|netto|steuer|rückgeld|ruckgeld|gegeben|change|tax|subtotal)/i
const CASH_KEYWORDS = /(gegeben|rückgeld|ruckgeld|\bbar\b|cash|change)/i
const MINIMUM_MERCHANT_LETTERS = 3
const MAXIMUM_MERCHANT_LENGTH = 255
const OLDEST_YEAR = 2000

/**
 * @param {string} line one line of the receipt
 * @return {number[]} all amounts in the line in cents
 */
function amountsIn(line) {
	return [...line.matchAll(AMOUNT_PATTERN)].map(([, whole, fraction]) => {
		const cents = Math.abs(Number(whole)) * 100 + Number(fraction)
		return whole.startsWith('-') ? -cents : cents
	})
}

/**
 * The total stands in the line with a keyword like "Summe", or in the line after it.
 *
 * @param {string[]} lines lines of the receipt
 * @return {number|null} total in cents
 */
function totalAfterKeyword(lines) {
	for (const [index, line] of lines.entries()) {
		if (!TOTAL_KEYWORDS.test(line) || NO_TOTAL_KEYWORDS.test(line)) {
			continue
		}
		const amounts = [...amountsIn(line), ...amountsIn(lines[index + 1] ?? '')].filter((cents) => cents > 0)
		if (amounts.length > 0) {
			return amounts[0]
		}
	}
	return null
}

/**
 * Without a keyword the largest amount is most likely the total; cash given and change are ignored.
 *
 * @param {string[]} lines lines of the receipt
 * @return {number|null} total in cents
 */
function largestAmount(lines) {
	const amounts = lines.filter((line) => !CASH_KEYWORDS.test(line)).flatMap(amountsIn).filter((cents) => cents > 0)
	return amounts.length > 0 ? Math.max(...amounts) : null
}

/**
 * @param {{day: string, month: string, year: string}} parts parts of a written date
 * @param {Date} today latest possible day of a receipt
 * @return {string|null} the date as "YYYY-MM-DD" if it exists and is not in the future
 */
function validIsoDate({ day, month, year }, today) {
	const fullYear = year.length === 2 ? 2000 + Number(year) : Number(year)
	const date = new Date(Date.UTC(fullYear, Number(month) - 1, Number(day)))
	const isRealDay = date.getUTCDate() === Number(day) && date.getUTCMonth() === Number(month) - 1
	const isPlausible = fullYear >= OLDEST_YEAR && date.getTime() <= Date.UTC(today.getFullYear(), today.getMonth(), today.getDate())
	return isRealDay && isPlausible ? date.toISOString().slice(0, 10) : null
}

/**
 * @param {string[]} lines lines of the receipt
 * @param {Date} today latest possible day of a receipt
 * @return {string|null} first valid date as "YYYY-MM-DD"
 */
function firstDate(lines, today) {
	for (const line of lines) {
		for (const { pattern, order } of DATE_PATTERNS) {
			const match = line.match(pattern)
			const date = match ? validIsoDate(Object.fromEntries(order.map((part, index) => [part, match[index + 1]])), today) : null
			if (date) {
				return date
			}
		}
	}
	return null
}

/**
 * The shop name is usually the first line that consists mostly of letters.
 *
 * @param {string[]} lines lines of the receipt
 * @return {string|null} name of the shop
 */
function merchantName(lines) {
	const line = lines.find((candidate) => {
		const letters = candidate.match(/\p{L}/gu)?.length ?? 0
		return letters >= MINIMUM_MERCHANT_LETTERS && letters * 2 > candidate.replace(/\s/g, '').length
	})
	return line ? line.slice(0, MAXIMUM_MERCHANT_LENGTH) : null
}

/**
 * Reads date, total and shop from the text of a receipt as text recognition returns it.
 *
 * @param {string} text recognized text, one receipt line per line
 * @param {Date} today latest possible day of a receipt
 * @return {{date: string|null, amountCents: number|null, merchant: string|null}} read values, null if not found
 */
export function parseReceiptText(text, today = new Date()) {
	const lines = text.split('\n').map((line) => line.replace(/\s+/g, ' ').trim()).filter((line) => line !== '')
	return {
		date: firstDate(lines, today),
		amountCents: totalAfterKeyword(lines) ?? largestAmount(lines),
		merchant: merchantName(lines),
	}
}
