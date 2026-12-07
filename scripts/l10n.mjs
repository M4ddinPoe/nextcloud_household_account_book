import { writeFileSync } from 'node:fs'
import process from 'node:process'
import { collectSourceStrings } from './l10n/sourceStrings.mjs'
import { findOutdatedFiles, findTranslationProblems } from './l10n/translationCheck.mjs'
import { readSourceTranslations, renderTranslationFiles } from './l10n/translationFiles.mjs'

/**
 * Writes all translation files Nextcloud loads from the maintained l10n/de.json.
 */
function build() {
	for (const [path, content] of renderTranslationFiles(readSourceTranslations())) {
		writeFileSync(path, content)
	}
	process.stdout.write('Translation files written.\n')
}

/**
 * Fails if a text is not translated, a translation is unused or generated files are outdated.
 */
function check() {
	const source = readSourceTranslations()
	const problems = [
		...findTranslationProblems(collectSourceStrings(), source.translations),
		...findOutdatedFiles(renderTranslationFiles(source)),
	]
	problems.forEach((problem) => process.stderr.write(`${problem}\n`))
	if (problems.length > 0) {
		process.exit(1)
	}
	process.stdout.write('Translations complete.\n')
}

const commands = { build, check }
const command = commands[process.argv[2]]
if (!command) {
	process.stderr.write('Usage: node scripts/l10n.mjs build|check\n')
	process.exit(1)
}
command()
