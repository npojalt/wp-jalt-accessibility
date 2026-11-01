#!/usr/bin/env bash
# Check WordPress plugin metadata consistency. Never modifies anything.
#
#   bin/check-metadata.sh                 consistency checks only
#   bin/check-metadata.sh --tag v1.2.3    also: tag == Version == Stable tag
#   bin/check-metadata.sh --warn-tested   also: warn if "Tested up to" < current WP major
#   bin/check-metadata.sh --strict-tested same, but fail
#
# Optional env: MAIN_FILE (auto-detected), VERSION_CONSTANT (e.g. MY_PLUGIN_VERSION):
# the name of a define( 'NAME', '1.2.3' ) or a (namespaced) const NAME = '1.2.3'.
set -euo pipefail

TAG="" TESTED_MODE=""
while [ $# -gt 0 ]; do
	case "$1" in
		--tag) TAG="${2#v}"; shift 2 ;;
		--warn-tested) TESTED_MODE=warn; shift ;;
		--strict-tested) TESTED_MODE=strict; shift ;;
		*) echo "unknown argument: $1" >&2; exit 2 ;;
	esac
done

errors=0
fail() { echo "::error::$*"; errors=$((errors + 1)); }
warn() { echo "::warning::$*"; }

# Main plugin file = the root-level PHP file carrying a "Plugin Name:" header.
MAIN_FILE="${MAIN_FILE:-$(grep -l -m1 -E '^[[:space:]*#@/]*Plugin Name:' ./*.php 2>/dev/null | head -n1 || true)}"
[ -n "$MAIN_FILE" ] || { echo "::error::No root PHP file with a 'Plugin Name:' header"; exit 1; }
[ -f readme.txt ] || { echo "::error::readme.txt missing"; exit 1; }

# header <file> <field> — value of a "Field: value" header line, trimmed.
header() {
	grep -m1 -iE "^[[:space:]*#@/]*$2:" "$1" | sed -E "s/^[^:]*:[[:space:]]*//; s/[[:space:]]*\r?$//" || true
}

plugin_version=$(header "$MAIN_FILE" 'Version')
stable_tag=$(header readme.txt 'Stable tag')
p_req_php=$(header "$MAIN_FILE" 'Requires PHP')
r_req_php=$(header readme.txt 'Requires PHP')
p_req_wp=$(header "$MAIN_FILE" 'Requires at least')
r_req_wp=$(header readme.txt 'Requires at least')
tested=$(header readme.txt 'Tested up to')
license=$(header "$MAIN_FILE" 'License')
text_domain=$(header "$MAIN_FILE" 'Text Domain')
slug=$(basename "$MAIN_FILE" .php)

echo "Main file: $MAIN_FILE  Version: ${plugin_version:-?}  Stable tag: ${stable_tag:-?}"

[ -n "$plugin_version" ] || fail "$MAIN_FILE has no Version: header"
[ -n "$stable_tag" ] || fail "readme.txt has no Stable tag:"
[ "$plugin_version" = "$stable_tag" ] || fail "Version ($plugin_version) != readme Stable tag ($stable_tag)"

if [ -n "${VERSION_CONSTANT:-}" ]; then
	const_version=$(grep -hoE "(define\(\s*'${VERSION_CONSTANT}'\s*,|const\s+${VERSION_CONSTANT}\s*=)\s*'[^']+'" "$MAIN_FILE" | sed -E "s/.*'([^']+)'$/\1/" || true)
	[ "$const_version" = "$plugin_version" ] || fail "$VERSION_CONSTANT ($const_version) != Version ($plugin_version)"
fi

[ -z "$r_req_php" ] || [ "$p_req_php" = "$r_req_php" ] || fail "Requires PHP differs: header $p_req_php, readme $r_req_php"
[ -z "$r_req_wp" ] || [ "$p_req_wp" = "$r_req_wp" ] || fail "Requires at least differs: header $p_req_wp, readme $r_req_wp"
[ -n "$p_req_php" ] || warn "No Requires PHP: header"
[ -n "$p_req_wp" ] || warn "No Requires at least: header"
[ -n "$tested" ] || fail "readme.txt has no Tested up to:"
[ -n "$license" ] || fail "$MAIN_FILE has no License: header"
[ -z "$text_domain" ] || [ "$text_domain" = "$slug" ] || warn "Text Domain ($text_domain) != slug ($slug)"
grep -qE '^=== .+ ===' readme.txt || fail "readme.txt first line should be '=== Plugin Name ==='"
grep -qE '^== Changelog ==' readme.txt || warn "readme.txt has no == Changelog == section"

if [ -n "$TAG" ]; then
	[ "$TAG" = "$plugin_version" ] || fail "Tag ($TAG) != Version ($plugin_version)"
fi

if [ -n "$TESTED_MODE" ] && [ -n "$tested" ]; then
	current=$(curl -fsS https://api.wordpress.org/core/version-check/1.7/ \
		| grep -oE '"current":"[0-9.]+"' | head -n1 | grep -oE '[0-9]+\.[0-9]+' | head -n1 || true)
	if [ -n "$current" ]; then
		tested_major=$(echo "$tested" | grep -oE '^[0-9]+(\.[0-9]+)?' || true)
		if [ -z "$tested_major" ]; then
			warn "Unparsable Tested up to ($tested)"
		elif [ "$(printf '%s\n%s\n' "$tested_major" "$current" | sort -V | head -n1)" != "$current" ]; then
			msg="readme Tested up to ($tested) is behind current WordPress ($current)"
			if [ "$TESTED_MODE" = strict ]; then fail "$msg"; else warn "$msg"; fi
		fi
	else
		warn "Could not reach api.wordpress.org to check Tested up to"
	fi
fi

if [ "$errors" -ne 0 ]; then
	echo "$errors metadata error(s)"
	exit 1
fi
echo "Metadata OK"
