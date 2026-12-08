const MAXIMUM_EDGE_PX = 2000
const JPEG_QUALITY = 0.9

/**
 * Scales a photo down to a size that is quick to upload and still sharp enough to read.
 *
 * @param {Blob} image chosen photo or image
 * @return {Promise<Blob>} the image as JPEG with at most MAXIMUM_EDGE_PX on its longer edge
 */
export async function prepareReceiptImage(image) {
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
