#!/usr/bin/env bash
#
# Baut das Frontend und packt die App als Nextcloud-Paket nach build/<app-id>-<version>.tar.gz.
# Ins Paket kommen nur die Laufzeit-Ordner (siehe RUNTIME_PATHS), nichts aus src/, tests/ oder Tool-Konfiguration.
#
set -euo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly PROJECT_ROOT
readonly BUILD_DIRECTORY="$PROJECT_ROOT/build"
readonly INFO_XML="$PROJECT_ROOT/appinfo/info.xml"
readonly RUNTIME_PATHS=(appinfo lib templates img js l10n)
readonly REQUIRED_PATHS=(appinfo/info.xml lib/AppInfo/Application.php templates/main.php js)

readonly COLOR_STEP=$'\033[1;34m'
readonly COLOR_OK=$'\033[1;32m'
readonly COLOR_ERROR=$'\033[1;31m'
readonly COLOR_RESET=$'\033[0m'

print_step() {
	echo
	echo "${COLOR_STEP}==> $1${COLOR_RESET}"
}

fail() {
	echo "${COLOR_ERROR}✗ $1${COLOR_RESET}" >&2
	exit 1
}

read_info_xml_value() {
	sed -n "s:.*<$1>\(.*\)</$1>.*:\1:p" "$INFO_XML" | head -n 1
}

require_command() {
	command -v "$1" >/dev/null 2>&1 || fail "Benötigtes Programm fehlt: $1"
}

build_frontend() {
	print_step "Frontend bauen"
	require_command npm
	(cd "$PROJECT_ROOT" && npm ci --no-audit --no-fund && npm run build)
}

copy_runtime_files() {
	local staging_directory="$1"
	print_step "Laufzeit-Dateien nach build/ kopieren"
	rm -rf "$staging_directory"
	mkdir -p "$staging_directory"
	for path in "${RUNTIME_PATHS[@]}"; do
		if [[ -e "$PROJECT_ROOT/$path" ]]; then
			cp -R "$PROJECT_ROOT/$path" "$staging_directory/"
		fi
	done
}

check_required_files() {
	local staging_directory="$1"
	print_step "Paketinhalt prüfen"
	for path in "${REQUIRED_PATHS[@]}"; do
		[[ -e "$staging_directory/$path" ]] || fail "Im Paket fehlt: $path"
	done
	find "$staging_directory/js" -name '*.mjs' | grep -q . || fail "Im Paket fehlt das gebaute Frontend (js/*.mjs)"
	echo "    ok"
}

create_archive() {
	local app_id="$1" archive_path="$2"
	print_step "Archiv erstellen"
	rm -f "$archive_path"
	COPYFILE_DISABLE=1 tar -C "$BUILD_DIRECTORY" -czf "$archive_path" "$app_id"
}

main() {
	local app_id version
	app_id="$(read_info_xml_value id)"
	version="$(read_info_xml_value version)"
	[[ -n "$app_id" && -n "$version" ]] || fail "App-Id oder Version in appinfo/info.xml nicht gefunden"

	local staging_directory="$BUILD_DIRECTORY/$app_id"
	local archive_path="$BUILD_DIRECTORY/$app_id-$version.tar.gz"

	build_frontend
	copy_runtime_files "$staging_directory"
	check_required_files "$staging_directory"
	create_archive "$app_id" "$archive_path"

	echo
	echo "${COLOR_OK}✓ Paket erstellt: build/$(basename "$archive_path")${COLOR_RESET}"
}

main "$@"
