import { readFileSync } from 'node:fs'

export const APP_ID = 'household_account_book'
export const SOURCE_FILE = 'l10n/de.json'
const GENERATED_LANGUAGES = ['de', 'de_DE']

/**
 * @return {{translations: Record<string, string|string[]>, pluralForm: string}} maintained German translations
 */
export function readSourceTranslations() {
	return JSON.parse(readFileSync(SOURCE_FILE, 'utf8'))
}

/**
 * @param {{translations: Record<string, string|string[]>, pluralForm: string}} source maintained translations
 * @return {string} translations in the JSON format the Nextcloud server reads
 */
function renderJson(source) {
	return JSON.stringify(source, null, '\t') + '\n'
}

/**
 * @param {{translations: Record<string, string|string[]>, pluralForm: string}} source maintained translations
 * @return {string} translations as script that registers them in the browser
 */
function renderScript(source) {
	const translations = JSON.stringify(source.translations, null, '\t').replace(/\n/g, '\n\t')
	return `OC.L10N.register(\n\t${JSON.stringify(APP_ID)},\n\t${translations},\n\t${JSON.stringify(source.pluralForm)}\n);\n`
}

/**
 * German is maintained once in de.json, informal ("du") for both de and de_DE.
 *
 * @param {{translations: Record<string, string|string[]>, pluralForm: string}} source maintained translations
 * @return {Map<string, string>} file path to expected file content
 */
export function renderTranslationFiles(source) {
	const files = new Map()
	for (const language of GENERATED_LANGUAGES) {
		files.set(`l10n/${language}.json`, renderJson(source))
		files.set(`l10n/${language}.js`, renderScript(source))
	}
	return files
}
