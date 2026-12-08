import { copyFile, mkdir } from 'node:fs/promises'
import { createRequire } from 'node:module'
import { dirname, join } from 'node:path'

const require = createRequire(import.meta.url)
const packageDirectory = (name) => dirname(require.resolve(`${name}/package.json`))

/**
 * Files tesseract.js loads at runtime. Only the LSTM engine is used, in the three builds for different CPU features;
 * the language data is the matching "best_int" variant.
 */
const OCR_ASSETS = [
	['tesseract.js', 'dist/worker.min.js'],
	['tesseract.js-core', 'tesseract-core-lstm.wasm.js'],
	['tesseract.js-core', 'tesseract-core-simd-lstm.wasm.js'],
	['tesseract.js-core', 'tesseract-core-relaxedsimd-lstm.wasm.js'],
	['@tesseract.js-data/deu', '4.0.0_best_int/deu.traineddata.gz'],
	['@tesseract.js-data/eng', '4.0.0_best_int/eng.traineddata.gz'],
]

/**
 * Vite plugin: copies the text recognition files to js/ocr, from where the app serves them itself.
 *
 * @param {string} outputDirectory target folder, relative to the project
 */
export function copyOcrAssets(outputDirectory = 'js/ocr') {
	return {
		name: 'copy-ocr-assets',
		apply: 'build',
		async closeBundle() {
			await mkdir(outputDirectory, { recursive: true })
			await Promise.all(OCR_ASSETS.map(([packageName, file]) => {
				const fileName = file.split('/').at(-1)
				return copyFile(join(packageDirectory(packageName), file), join(outputDirectory, fileName))
			}))
		},
	}
}
