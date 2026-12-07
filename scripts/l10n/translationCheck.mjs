import { existsSync, readFileSync } from 'node:fs'

const PLACEHOLDER_PATTERN = /\{\w+\}|%[sdn]/g
const PLURAL_KEY_PATTERN = /^_(.*)_::_(.*)_$/s

/**
 * @param {string} text source text or translation
 * @return {string} sorted placeholders, e.g. "%n {name}"
 */
function placeholdersOf(text) {
	return (text.match(PLACEHOLDER_PATTERN) ?? []).sort().join(' ')
}

/**
 * @param {string} key translation key
 * @param {string|string[]} translation German translation
 * @return {boolean} true if the translation keeps all placeholders of the source text
 */
function keepsPlaceholders(key, translation) {
	const pluralMatch = key.match(PLURAL_KEY_PATTERN)
	if (!pluralMatch) {
		return typeof translation === 'string' && placeholdersOf(key) === placeholdersOf(translation)
	}
	return Array.isArray(translation)
		&& placeholdersOf(pluralMatch[1]) === placeholdersOf(translation[0])
		&& placeholdersOf(pluralMatch[2]) === placeholdersOf(translation[1])
}

/**
 * @param {Set<string>} sourceStrings texts used in the code
 * @param {Record<string, string|string[]>} translations maintained translations
 * @return {string[]} problems with the maintained translations
 */
export function findTranslationProblems(sourceStrings, translations) {
	const translatedKeys = Object.keys(translations)
	return [
		...[...sourceStrings].filter((text) => !(text in translations)).map((text) => `Missing translation: ${text}`),
		...translatedKeys.filter((key) => !sourceStrings.has(key)).map((key) => `Unused translation: ${key}`),
		...translatedKeys.filter((key) => !keepsPlaceholders(key, translations[key])).map((key) => `Placeholders differ: ${key}`),
	]
}

/**
 * @param {Map<string, string>} expectedFiles file path to expected content
 * @return {string[]} problems with generated translation files
 */
export function findOutdatedFiles(expectedFiles) {
	return [...expectedFiles]
		.filter(([path, content]) => !existsSync(path) || readFileSync(path, 'utf8') !== content)
		.map(([path]) => `Outdated file, run "npm run l10n:build": ${path}`)
}
