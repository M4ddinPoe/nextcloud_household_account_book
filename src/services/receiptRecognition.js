import { parseReceiptText } from '../models/receiptText.js'
import { cancelServerRecognition, fetchServerRecognition, fetchServerRecognitionAvailability, startServerRecognition } from './receiptApi.js'
import { readReceiptText } from './tesseractReceiptReader.js'

export const POLL_INTERVAL_MS = 2000
export const SERVER_TIMEOUT_MS = 2 * 60 * 1000

export const READER_SERVER = 'server'
export const READER_BROWSER = 'browser'
export const READER_NONE = 'none'
export const SERVER_UNAVAILABLE = 'unavailable'
export const SERVER_FAILED = 'failed'
export const SERVER_TIMEOUT = 'timeout'
export const SERVER_UNUSABLE = 'unusable'

const STATUS_DONE = 'done'
const STATUS_PENDING = 'pending'
const NO_FIELDS = { date: null, amountCents: null, merchant: null }

/**
 * @param {number} milliseconds time to wait
 */
function wait(milliseconds) {
	return new Promise((resolve) => setTimeout(resolve, milliseconds))
}

/**
 * @param {{status: string, fields?: object, text?: string, provider?: string}} recognition finished recognition
 * @return {{result?: object, reason?: string, answer?: string}} read values and provider, or why there are none
 *     and, for an answer without date and amount, the answer of the AI
 */
function serverOutcome(recognition) {
	if (recognition.status !== STATUS_DONE) {
		return { reason: SERVER_FAILED }
	}
	const fields = recognition.fields ?? parseReceiptText(recognition.text ?? '')
	if (fields.date !== null || fields.amountCents !== null) {
		return { result: { fields, provider: recognition.provider ?? null } }
	}
	return recognition.text ? { reason: SERVER_UNUSABLE, answer: recognition.text } : { reason: SERVER_UNUSABLE }
}

/**
 * @param {number} recognitionId recognition the browser no longer waits for
 */
async function cancelQuietly(recognitionId) {
	try {
		await cancelServerRecognition(recognitionId)
	} catch {
		// The server deletes left over images after a day anyway.
	}
}

/**
 * Waits for the AI of Nextcloud; gives up and cancels the recognition after SERVER_TIMEOUT_MS.
 *
 * @param {Blob} image photo of the receipt
 * @return {Promise<object>} result of serverOutcome, or SERVER_TIMEOUT as reason
 */
async function recognizeOnServer(image) {
	const recognitionId = await startServerRecognition(image)
	for (let waited = 0; waited < SERVER_TIMEOUT_MS; waited += POLL_INTERVAL_MS) {
		await wait(POLL_INTERVAL_MS)
		const recognition = await fetchServerRecognition(recognitionId)
		if (recognition.status !== STATUS_PENDING) {
			return serverOutcome(recognition)
		}
	}
	await cancelQuietly(recognitionId)
	return { reason: SERVER_TIMEOUT }
}

/**
 * @param {Blob} image photo of the receipt
 * @return {Promise<{result?: object, reason?: string, answer?: string}>} the server result, or why there is none
 */
async function tryServer(image) {
	try {
		if (!await fetchServerRecognitionAvailability()) {
			return { reason: SERVER_UNAVAILABLE }
		}
		return await recognizeOnServer(image)
	} catch {
		return { reason: SERVER_FAILED }
	}
}

/**
 * Reads date, total and shop of a receipt: with the AI of Nextcloud if one is set up, otherwise in the browser.
 *
 * @param {Blob} image photo of the receipt
 * @return {Promise<{fields: {date: string|null, amountCents: number|null, merchant: string|null}, reader: object}>}
 *     read values, null if not found, and who read them: READER_SERVER with the provider name, or READER_BROWSER
 *     or READER_NONE with the reason why the server did not read them and an unusable answer of the AI, if any
 */
export async function recognizeReceipt(image) {
	const { result, ...whyNotServer } = await tryServer(image)
	if (result) {
		return { fields: result.fields, reader: { kind: READER_SERVER, provider: result.provider } }
	}
	try {
		return { fields: parseReceiptText(await readReceiptText(image)), reader: { kind: READER_BROWSER, ...whyNotServer } }
	} catch {
		return { fields: NO_FIELDS, reader: { kind: READER_NONE, ...whyNotServer } }
	}
}
