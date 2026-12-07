import { describe, expect, it, vi } from 'vitest'
import { centsToInputText, formatCents, parseAmountToCents } from './money.js'

vi.mock('@nextcloud/l10n', () => ({ getCanonicalLocale: () => 'de-DE' }))

describe('money', () => {
	it.each([
		['12', 1200],
		['12,5', 1250],
		['12,50', 1250],
		['1.234,56', 123456],
		['1234.56', 123456],
		[' 7 ', 700],
		['1.234', 123400],
		['2.500', 250000],
		['1.234.567,8', 123456780],
		['12.5', 1250],
	])('parses %s to %i cents', (text, cents) => {
		expect(parseAmountToCents(text)).toBe(cents)
	})

	it.each(['', 'abc', '-5', '12,345', '1,2,3', '1.2,5', '12.345.6', '1.23.456'])('rejects %s', (text) => {
		expect(parseAmountToCents(text)).toBeNull()
	})

	it('formats cents as euro in the user locale', () => {
		expect(formatCents(123456).replace(/\s/g, ' ')).toBe('1.234,56 €')
	})

	it('converts cents to input text', () => {
		expect(centsToInputText(1250)).toBe('12,50')
	})
})
