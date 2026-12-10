import { t } from '@nextcloud/l10n'
import { onUnmounted, ref } from 'vue'
import { APP_ID } from '../../appId.js'
import { fetchNextcloudFile } from '../../services/nextcloudFileContent.js'
import { ImageConversionBlockedError, MAXIMUM_UPLOAD_BYTES, prepareReceiptImage } from '../../services/receiptImage.js'
import { recognizeReceipt } from '../../services/receiptRecognition.js'

export const STEP_CHOOSE = 'choose'
export const STEP_READING = 'reading'
export const STEP_REVIEW = 'review'

/**
 * @param {Error} error why the image could not be prepared
 * @return {string} message for the user
 */
function readingErrorMessage(error) {
	if (error instanceof ImageConversionBlockedError) {
		return t(APP_ID, 'Your browser blocks converting this image, for example because of its fingerprinting protection. Please choose a JPEG, PNG or WebP image of at most {size} MB.', { size: MAXIMUM_UPLOAD_BYTES / 1024 / 1024 })
	}
	return t(APP_ID, 'The image could not be opened. Please choose a JPEG, PNG or WebP image.')
}

/**
 * @param {object} state refs of useReceiptReading
 * @param {() => Promise<Blob>} loadImage loads the chosen image
 */
async function readReceipt(state, loadImage) {
	state.errorMessage.value = ''
	state.step.value = STEP_READING
	try {
		const image = await prepareReceiptImage(await loadImage())
		state.imageUrl.value = URL.createObjectURL(image)
		const { fields: { date, amountCents, merchant }, reader } = await recognizeReceipt(image)
		state.suggestion.value = { title: merchant ?? '', amountCents, date }
		state.reader.value = reader
		state.hasReadNothing.value = date === null && amountCents === null
		state.step.value = STEP_REVIEW
	} catch (error) {
		state.errorMessage.value = readingErrorMessage(error)
		state.step.value = STEP_CHOOSE
	}
}

/**
 * Steps of capturing a receipt: choose an image, read it, review the suggested expense.
 */
export function useReceiptReading() {
	const state = {
		step: ref(STEP_CHOOSE),
		imageUrl: ref(''),
		suggestion: ref(null),
		reader: ref(null),
		hasReadNothing: ref(false),
		errorMessage: ref(''),
	}

	onUnmounted(() => state.imageUrl.value && URL.revokeObjectURL(state.imageUrl.value))

	return {
		...state,
		readUploadedImage: (file) => readReceipt(state, async () => file),
		readNextcloudImage: (path) => readReceipt(state, () => fetchNextcloudFile(path)),
	}
}
