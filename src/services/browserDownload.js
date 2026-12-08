/**
 * Lets the browser save a text as file, as if it had been downloaded.
 *
 * @param {string} fileName suggested file name
 * @param {string} content file content
 * @param {string} mimeType type of the content
 */
export function downloadTextFile(fileName, content, mimeType) {
	const url = URL.createObjectURL(new Blob([content], { type: mimeType }))
	const link = document.createElement('a')
	link.href = url
	link.download = fileName
	document.body.appendChild(link)
	link.click()
	link.remove()
	URL.revokeObjectURL(url)
}
