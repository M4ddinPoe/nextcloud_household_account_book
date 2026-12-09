import { afterEach, describe, expect, it, vi } from 'vitest'
import { ImageConversionBlockedError, MAXIMUM_UPLOAD_BYTES, prepareReceiptImage } from './receiptImage.js'

/**
 * A canvas whose pixels read back as written, or as noise like with fingerprinting protection.
 *
 * @param {boolean} isReliable whether read pixels match the drawn ones
 */
function fakeCanvas(isReliable) {
	const drawn = new Uint8ClampedArray(16)
	return {
		width: 0,
		height: 0,
		getContext: () => ({
			set fillStyle(color) { this.color = color },
			fillRect(x) { drawn.set(this.color === '#ff0000' ? [255, 0, 0, 255] : [0, 0, 255, 255], x * 4) },
			getImageData: () => ({ data: isReliable ? drawn : drawn.map((value) => 255 - value) }),
			drawImage: vi.fn(),
		}),
		toBlob: (callback) => callback(new Blob(['scaled'], { type: 'image/jpeg' })),
	}
}

describe('prepareReceiptImage', () => {
	afterEach(() => {
		vi.restoreAllMocks()
		delete globalThis.createImageBitmap
	})

	it('uses a small enough JPEG, PNG or WebP image unchanged, without drawing it', async () => {
		globalThis.createImageBitmap = vi.fn()
		const photo = new Blob(['jpeg'], { type: 'image/jpeg' })

		await expect(prepareReceiptImage(photo)).resolves.toBe(photo)
		expect(globalThis.createImageBitmap).not.toHaveBeenCalled()
	})

	it('scales down images that are too large or of another type', async () => {
		globalThis.createImageBitmap = vi.fn().mockResolvedValue({ width: 4000, height: 3000, close: vi.fn() })
		vi.spyOn(document, 'createElement').mockImplementation(() => fakeCanvas(true))
		const photo = new Blob(['heic'], { type: 'image/heic' })

		const prepared = await prepareReceiptImage(photo)

		expect(prepared.type).toBe('image/jpeg')
	})

	it('refuses to convert when the browser falsifies drawn images', async () => {
		globalThis.createImageBitmap = vi.fn().mockResolvedValue({ width: 4000, height: 3000, close: vi.fn() })
		vi.spyOn(document, 'createElement').mockImplementation(() => fakeCanvas(false))
		const largePhoto = new Blob([new Uint8Array(MAXIMUM_UPLOAD_BYTES + 1)], { type: 'image/jpeg' })

		await expect(prepareReceiptImage(largePhoto)).rejects.toBeInstanceOf(ImageConversionBlockedError)
	})
})
