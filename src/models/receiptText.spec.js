import { describe, expect, it } from 'vitest'
import { parseReceiptText } from './receiptText.js'

const TODAY = new Date(2026, 11, 8)

const SUPERMARKET_RECEIPT = `
REWE Markt GmbH
Hauptstr. 12
12345 Musterstadt
BIO MILCH 1,19 B
BROT 2,49 B
PFAND -0,25 A
SUMME EUR 3,43
Geg. BAR EUR 10,00
Rückgeld EUR 6,57
MwSt 7% 0,22
05.12.26 18:31 Bon-Nr. 4711
`

describe('parseReceiptText', () => {
	it('reads the shop, the total next to the keyword and the date of a typical receipt', () => {
		expect(parseReceiptText(SUPERMARKET_RECEIPT, TODAY)).toEqual({ date: '2026-12-05', amountCents: 343, merchant: 'REWE Markt GmbH' })
	})

	it('takes the total from the next line when the keyword stands alone', () => {
		expect(parseReceiptText('Bäckerei\nZu zahlen\n4.80 EUR', TODAY).amountCents).toBe(480)
	})

	it('ignores the subtotal and takes the largest amount without cash lines when no total keyword exists', () => {
		const text = 'Kiosk\nZwischensumme 2,00\nCola 2,00\nChips 3,50\nBAR 20,00'

		expect(parseReceiptText(text, TODAY).amountCents).toBe(350)
	})

	it('reads ISO dates and years with four digits', () => {
		expect(parseReceiptText('Shop\n2026-11-30', TODAY).date).toBe('2026-11-30')
		expect(parseReceiptText('Shop\n1.12.2026 10:00', TODAY).date).toBe('2026-12-01')
	})

	it('skips dates that do not exist or lie in the future', () => {
		expect(parseReceiptText('31.02.2026\n09.12.2026\n07.12.2026', TODAY).date).toBe('2026-12-07')
	})

	it('returns nothing it cannot find', () => {
		expect(parseReceiptText('12 34\n---', TODAY)).toEqual({ date: null, amountCents: null, merchant: null })
	})
})
