import { parseReceiptText } from '../models/receiptText.js'
import { fetchServerRecognition, fetchServerRecognitionAvailability, startServerRecognition } from './receiptApi.js'
import { readReceiptText } from './tesseractReceiptReader.js'

export const POLL_INTERVAL_MS = 2000
export const SERVER_TIMEOUT_MS = 2 * 60 * 1000

const STATUS_DONE = 'done'
const STATUS_PENDING = 'pending'

/**
 * @param {number} milliseconds time to wait
 */
function wait(milliseconds) {
	return new Promise((resolve) => setTimeout(resolve, milliseconds))
}

/**
 * @param {{date: string|null, amountCents: number|null}} fields values read by the server
 * @return {object|null} the values, null if neither date nor amount could be read
 */
function usableFields(fields) {
	return fields.date === null && fields.amountCents === null ? null : fields
}

/**
 * Waits for the AI of Nextcloud; gives up after SERVER_TIMEOUT_MS.
 *
 * @param {Blob} image photo of the receipt
 * @return {Promise<object|null>} read values, null if the server read neither date nor amount
 */
async function recognizeOnServer(image) {
	const recognitionId = await startServerRecognition(image)
	for (let waited = 0; waited < SERVER_TIMEOUT_MS; waited += POLL_INTERVAL_MS) {
		await wait(POLL_INTERVAL_MS)
		const recognition = await fetchServerRecognition(recognitionId)
		if (recognition.status !== STATUS_PENDING) {
			return recognition.status === STATUS_DONE ? usableFields(recognition.fields ?? parseReceiptText(recognition.text ?? '')) : null
		}
	}
	return null
}

/**
 * @param {Blob} image photo of the receipt
 * @return {Promise<object|null>} read values, null if the server has no AI or failed
 */
async function tryServer(image) {
	try {
		return await fetchServerRecognitionAvailability() ? await recognizeOnServer(image) : null
	} catch {
		return null
	}
}

/**
 * Reads date, total and shop of a receipt: with the AI of Nextcloud if one is set up, otherwise in the browser.
 *
 * @param {Blob} image photo of the receipt
 * @return {Promise<{date: string|null, amountCents: number|null, merchant: string|null}>} read values, null if not found
 */
export async function recognizeReceipt(image) {
	const serverFields = await tryServer(image)
	if (serverFields) {
		return serverFields
	}
	try {
		return parseReceiptText(await readReceiptText(image))
	} catch {
		return { date: null, amountCents: null, merchant: null }
	}
}
