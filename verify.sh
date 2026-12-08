#!/usr/bin/env bash
#
# Baut das Projekt, prüft Code Style und statische Analyse und führt alle Tests aus.
# Bricht beim ersten Fehler ab. Ein Feature ist erst fertig, wenn dieses Skript grün ist.
#
set -euo pipefail

readonly PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_ROOT"

readonly COLOR_STEP=$'\033[1;34m'
readonly COLOR_OK=$'\033[1;32m'
readonly COLOR_WARN=$'\033[1;33m'
readonly COLOR_ERROR=$'\033[1;31m'
readonly COLOR_RESET=$'\033[0m'

print_step() {
	echo
	echo "${COLOR_STEP}==> $1${COLOR_RESET}"
}

print_skip() {
	echo "${COLOR_WARN}    übersprungen: $1${COLOR_RESET}"
}

report_failure() {
	echo
	echo "${COLOR_ERROR}✗ verify.sh fehlgeschlagen (Zeile $1).${COLOR_RESET}"
}
trap 'report_failure $LINENO' ERR

require_command() {
	if ! command -v "$1" >/dev/null 2>&1; then
		echo "${COLOR_ERROR}Benötigtes Programm fehlt: $1${COLOR_RESET}"
		exit 1
	fi
}

has_php_project() {
	[[ -f composer.json ]]
}

has_frontend_project() {
	[[ -f package.json ]]
}

install_php_dependencies() {
	print_step "PHP-Abhängigkeiten installieren"
	require_command php
	require_command composer
	composer install --no-interaction --no-progress --prefer-dist
}

install_frontend_dependencies() {
	print_step "Frontend-Abhängigkeiten installieren"
	require_command node
	require_command npm
	npm ci --no-audit --no-fund
}

check_php_syntax() {
	print_step "PHP-Syntax prüfen"
	local php_files
	php_files="$(find lib tests appinfo -name '*.php' 2>/dev/null || true)"
	if [[ -z "$php_files" ]]; then
		print_skip "keine PHP-Dateien gefunden"
		return
	fi
	echo "$php_files" | xargs -n 1 php -l -d display_errors=1 >/dev/null
	echo "    ok"
}

check_openapi_spec() {
	print_step "OpenAPI-Beschreibung prüfen (openapi-extractor)"
	local generated_spec
	generated_spec="$(mktemp)"
	vendor/bin/generate-spec . "$generated_spec"
	if ! cmp -s "$generated_spec" openapi.json; then
		rm -f "$generated_spec"
		echo "${COLOR_ERROR}openapi.json ist veraltet. Mit 'composer run openapi' neu erzeugen.${COLOR_RESET}"
		return 1
	fi
	rm -f "$generated_spec"
	echo "    ok"
}

run_php_checks() {
	check_php_syntax
	print_step "PHP-Code-Style prüfen (PHP-CS-Fixer)"
	composer run cs:check
	print_step "Statische Analyse (Psalm)"
	composer run psalm
	print_step "Methodenlänge und Komplexität (PHPMD)"
	composer run phpmd
	check_openapi_spec
}

run_frontend_checks() {
	print_step "Frontend-Lint (ESLint, Stylelint)"
	npm run lint
	print_step "Übersetzungen prüfen"
	npm run l10n:check
	print_step "Frontend bauen"
	npm run build
}

run_php_tests() {
	print_step "PHP-Unit-Tests (PHPUnit, inkl. CodeSizeTest)"
	composer run test:unit
}

run_frontend_tests() {
	print_step "Frontend-Tests (Vitest)"
	npm run test
}

verify_php() {
	if ! has_php_project; then
		print_step "PHP"
		print_skip "keine composer.json vorhanden"
		return
	fi
	install_php_dependencies
	run_php_checks
	run_php_tests
}

verify_frontend() {
	if ! has_frontend_project; then
		print_step "Frontend"
		print_skip "keine package.json vorhanden"
		return
	fi
	install_frontend_dependencies
	run_frontend_checks
	run_frontend_tests
}

main() {
	verify_php
	verify_frontend
	echo
	echo "${COLOR_OK}✓ verify.sh erfolgreich: Build, Prüfungen und Tests grün.${COLOR_RESET}"
}

main "$@"
