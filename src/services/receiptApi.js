import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/**
 * @return {Promise<boolean>} whether the AI of Nextcloud can read receipts
 */
export async function fetchServerRecognitionAvailability() {
	const response = await axios.get(generateUrl('/apps/household_account_book/api/receipts/availability'))
	return response.data.isAvailable
}

/**
 * @param {Blob} image photo of the receipt
 * @return {Promise<number>} id of the started recognition
 */
export async function startServerRecognition(image) {
	const formData = new FormData()
	formData.append('receipt', image, 'receipt.jpg')
	const response = await axios.post(generateUrl('/apps/household_account_book/api/receipts/recognitions'), formData)
	return response.data.id
}

/**
 * @param {number} recognitionId started recognition
 * @return {Promise<{status: string, fields?: object, text?: string}>} its state; once finished it can no longer be fetched
 */
export async function fetchServerRecognition(recognitionId) {
	const response = await axios.get(generateUrl('/apps/household_account_book/api/receipts/recognitions/{recognitionId}', { recognitionId }))
	return response.data
}

/**
 * Gives up a recognition; the server deletes its image and task.
 *
 * @param {number} recognitionId started recognition
 */
export async function cancelServerRecognition(recognitionId) {
	await axios.delete(generateUrl('/apps/household_account_book/api/receipts/recognitions/{recognitionId}', { recognitionId }))
}
