const DIRECTLY_USABLE_TYPES = ['image/jpeg', 'image/png', 'image/webp']
export const MAXIMUM_UPLOAD_BYTES = 10 * 1024 * 1024
const MAXIMUM_EDGE_PX = 2000
const JPEG_QUALITY = 0.9
const PROBE_COLORS = ['#ff0000', '#0000ff']

/**
 * The browser falsifies drawn images, e.g. LibreWolf or Tor Browser with fingerprinting protection.
 */
export class ImageConversionBlockedError extends Error {
}

/**
 * Draws two known pixels and reads them back. Fingerprinting protection returns other pixels.
 *
 * @return {boolean} whether images drawn on a canvas come out unchanged
 */
function canvasIsReliable() {
	const canvas = document.createElement('canvas')
	canvas.width = PROBE_COLORS.length
	canvas.height = 1
	const context = canvas.getContext('2d')
	PROBE_COLORS.forEach((color, x) => {
		context.fillStyle = color
		context.fillRect(x, 0, 1, 1)
	})
	const [red1, , , , , , blue2] = context.getImageData(0, 0, PROBE_COLORS.length, 1).data
	return red1 === 255 && blue2 === 255
}

/**
 * @param {Blob} image image the browser can decode
 * @return {Promise<Blob>} the image as JPEG with at most MAXIMUM_EDGE_PX on its longer edge
 */
async function scaleDown(image) {
	const bitmap = await createImageBitmap(image)
	const scale = Math.min(1, MAXIMUM_EDGE_PX / Math.max(bitmap.width, bitmap.height))
	const canvas = document.createElement('canvas')
	canvas.width = Math.round(bitmap.width * scale)
	canvas.height = Math.round(bitmap.height * scale)
	canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height)
	bitmap.close()
	return new Promise((resolve, reject) => {
		canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('The image could not be converted.'))), 'image/jpeg', JPEG_QUALITY)
	})
}

/**
 * Images the server and the text recognition can read are used unchanged. Only other types or too large
 * images are converted, because converting draws on a canvas, which some browsers falsify for privacy.
 *
 * @param {Blob} image chosen photo or image
 * @return {Promise<Blob>} a JPEG, PNG or WebP image of at most MAXIMUM_UPLOAD_BYTES
 * @throws {ImageConversionBlockedError} if the image needs converting but the browser falsifies drawn images
 */
export async function prepareReceiptImage(image) {
	if (DIRECTLY_USABLE_TYPES.includes(image.type) && image.size <= MAXIMUM_UPLOAD_BYTES) {
		return image
	}
	if (!canvasIsReliable()) {
		throw new ImageConversionBlockedError('The browser falsifies drawn images.')
	}
	return scaleDown(image)
}
