import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { cancelServerRecognition, fetchServerRecognition, fetchServerRecognitionAvailability, startServerRecognition } from './receiptApi.js'
import { POLL_INTERVAL_MS, recognizeReceipt, SERVER_TIMEOUT_MS } from './receiptRecognition.js'
import { readReceiptText } from './tesseractReceiptReader.js'

vi.mock('./receiptApi.js')
vi.mock('./tesseractReceiptReader.js')

const image = new Blob(['jpeg'])
const serverFields = { date: '2026-12-05', amountCents: 999, merchant: 'Bakery' }
const browserFields = { date: '2026-12-01', amountCents: 350, merchant: 'Kiosk' }

describe('recognizeReceipt', () => {
	beforeEach(() => {
		vi.resetAllMocks()
		vi.useFakeTimers()
		readReceiptText.mockResolvedValue('Kiosk\nSUMME 3,50\n01.12.2026')
	})

	afterEach(() => {
		vi.useRealTimers()
	})

	it('reads the receipt in the browser when Nextcloud has no AI', async () => {
		fetchServerRecognitionAvailability.mockResolvedValue(false)

		await expect(recognizeReceipt(image)).resolves.toEqual({ fields: browserFields, reader: { kind: 'browser', reason: 'unavailable' } })
		expect(startServerRecognition).not.toHaveBeenCalled()
	})

	it('waits for the AI of Nextcloud and returns its values', async () => {
		fetchServerRecognitionAvailability.mockResolvedValue(true)
		startServerRecognition.mockResolvedValue(7)
		fetchServerRecognition.mockResolvedValueOnce({ status: 'pending' }).mockResolvedValueOnce({ status: 'done', fields: serverFields, provider: 'MistralAI' })

		const result = recognizeReceipt(image)
		await vi.advanceTimersByTimeAsync(POLL_INTERVAL_MS * 2)

		await expect(result).resolves.toEqual({ fields: serverFields, reader: { kind: 'server', provider: 'MistralAI' } })
		expect(fetchServerRecognition).toHaveBeenCalledWith(7)
		expect(readReceiptText).not.toHaveBeenCalled()
	})

	it('reads the text that the text recognition of Nextcloud returns', async () => {
		fetchServerRecognitionAvailability.mockResolvedValue(true)
		startServerRecognition.mockResolvedValue(7)
		fetchServerRecognition.mockResolvedValue({ status: 'done', text: 'Bakery\nTOTAL 4.20' })

		const result = recognizeReceipt(image)
		await vi.advanceTimersByTimeAsync(POLL_INTERVAL_MS)

		await expect(result).resolves.toEqual({ fields: expect.objectContaining({ amountCents: 420, merchant: 'Bakery' }), reader: { kind: 'server', provider: null } })
	})

	it('falls back to the browser when the AI of Nextcloud reads neither date nor amount', async () => {
		fetchServerRecognitionAvailability.mockResolvedValue(true)
		startServerRecognition.mockResolvedValue(7)
		fetchServerRecognition.mockResolvedValue({ status: 'done', text: 'I cannot read this receipt.' })

		const result = recognizeReceipt(image)
		await vi.advanceTimersByTimeAsync(POLL_INTERVAL_MS)

		await expect(result).resolves.toEqual({
			fields: browserFields,
			reader: { kind: 'browser', reason: 'unusable', answer: 'I cannot read this receipt.' },
		})
	})

	it('falls back to the browser when the AI of Nextcloud fails', async () => {
		fetchServerRecognitionAvailability.mockResolvedValue(true)
		startServerRecognition.mockResolvedValue(7)
		fetchServerRecognition.mockResolvedValue({ status: 'failed' })

		const result = recognizeReceipt(image)
		await vi.advanceTimersByTimeAsync(POLL_INTERVAL_MS)

		await expect(result).resolves.toEqual({ fields: browserFields, reader: { kind: 'browser', reason: 'failed' } })
	})

	it('cancels the recognition and falls back to the browser when the AI of Nextcloud takes too long', async () => {
		fetchServerRecognitionAvailability.mockResolvedValue(true)
		startServerRecognition.mockResolvedValue(7)
		fetchServerRecognition.mockResolvedValue({ status: 'pending' })
		cancelServerRecognition.mockRejectedValue(new Error('already gone'))

		const result = recognizeReceipt(image)
		await vi.advanceTimersByTimeAsync(SERVER_TIMEOUT_MS)

		await expect(result).resolves.toEqual({ fields: browserFields, reader: { kind: 'browser', reason: 'timeout' } })
		expect(cancelServerRecognition).toHaveBeenCalledWith(7)
	})

	it('returns empty values when nothing can read the receipt', async () => {
		fetchServerRecognitionAvailability.mockRejectedValue(new Error('offline'))
		readReceiptText.mockRejectedValue(new Error('no wasm'))

		await expect(recognizeReceipt(image)).resolves.toEqual({
			fields: { date: null, amountCents: null, merchant: null },
			reader: { kind: 'none', reason: 'failed' },
		})
	})
})
