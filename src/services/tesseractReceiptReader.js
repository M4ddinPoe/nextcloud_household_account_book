import { generateFilePath, generateUrl } from '@nextcloud/router'
import { APP_ID } from '../appId.js'

const LANGUAGES = ['deu', 'eng']

/**
 * Reads the text of a receipt in the browser. Worker, engine and language data come with the app,
 * because Nextcloud does not allow loading scripts from other servers. The language data goes through
 * an app route, because web servers set up for Nextcloud do not deliver .gz files from app folders.
 *
 * @param {Blob} image photo of the receipt
 * @return {Promise<string>} recognized text, one line per receipt line
 */
export async function readReceiptText(image) {
	const { createWorker, OEM } = await import('tesseract.js')
	const assetPath = generateFilePath(APP_ID, 'js', 'ocr')
	const worker = await createWorker(LANGUAGES, OEM.LSTM_ONLY, {
		workerPath: `${assetPath}/worker.min.js`,
		corePath: assetPath,
		langPath: generateUrl('/apps/household_account_book/ocr'),
		workerBlobURL: false,
	})
	try {
		const { data } = await worker.recognize(image)
		return data.text
	} finally {
		await worker.terminate()
	}
}
