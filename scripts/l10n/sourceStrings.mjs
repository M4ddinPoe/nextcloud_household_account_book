import { globSync, readFileSync } from 'node:fs'

const JS_SINGULAR_PATTERN = /\bt\(\s*APP_ID\s*,\s*'((?:\\.|[^'\\])*)'/g
const JS_PLURAL_PATTERN = /\bn\(\s*APP_ID\s*,\s*'((?:\\.|[^'\\])*)'\s*,\s*'((?:\\.|[^'\\])*)'/g
const PHP_SINGULAR_PATTERN = /l10n->t\(\s*'((?:\\.|[^'\\])*)'/g
const CATEGORY_TREE_ENTRY_PATTERN = /^\t+'((?:\\.|[^'\\])*)' => \[/gm
const NAVIGATION_NAME_PATTERN = /<name>([^<]+)<\/name>/g

/**
 * @param {string} quotedText text between single quotes in source code
 * @return {string} text without escape backslashes
 */
function unescape(quotedText) {
	return quotedText.replace(/\\(.)/g, '$1')
}

/**
 * @param {string} singular English singular text
 * @param {string} plural English plural text
 * @return {string} key Nextcloud uses for plural translations
 */
export function pluralKey(singular, plural) {
	return `_${singular}_::_${plural}_`
}

/**
 * @param {string} pattern glob pattern relative to the project root
 * @return {string[]} contents of all matching files except tests
 */
function readSources(pattern) {
	return globSync(pattern)
		.filter((path) => !path.includes('.spec.'))
		.map((path) => readFileSync(path, 'utf8'))
}

/**
 * @param {string[]} contents source file contents
 * @param {RegExp} pattern pattern whose first group is the text
 * @return {string[]} all matched texts
 */
function matchAll(contents, pattern) {
	return contents.flatMap((content) => [...content.matchAll(pattern)].map((match) => unescape(match[1])))
}

/**
 * Collects every text the app shows through Nextcloud's translation functions.
 *
 * @return {Set<string>} translation keys as used in l10n/*.json
 */
export function collectSourceStrings() {
	const frontend = readSources('src/**/*.{js,vue}')
	const backend = readSources('lib/**/*.php')
	const frontendPlurals = frontend.flatMap((content) => [...content.matchAll(JS_PLURAL_PATTERN)]
		.map((match) => pluralKey(unescape(match[1]), unescape(match[2]))))
	return new Set([
		...matchAll(frontend, JS_SINGULAR_PATTERN),
		...frontendPlurals,
		...matchAll(backend, PHP_SINGULAR_PATTERN),
		...matchAll(readSources('lib/Service/DefaultCategories.php'), CATEGORY_TREE_ENTRY_PATTERN),
		...matchAll(readSources('appinfo/info.xml'), NAVIGATION_NAME_PATTERN),
	])
}
