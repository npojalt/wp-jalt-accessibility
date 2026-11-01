#!/usr/bin/env bash
# Fail if any commit message in a range matches a banned pattern.
#
#   bin/check-commit-messages.sh origin/main..HEAD   (or a single rev = all its ancestors)
#
# Default policy: no AI-tool attribution (tool names, Co-Authored-By trailers
# for bots, "Generated with" lines, session links). Override with
# BANNED_PATTERN (extended regex, case-insensitive) to suit the repo's rules.
set -euo pipefail

RANGE="${1:?usage: $0 <git-range>}"
BANNED_PATTERN="${BANNED_PATTERN:-claude|anthropic|generated with|co-authored-by|claude\.ai/code}"

shas=$(git rev-list "$RANGE") || {
	echo "::error::Cannot resolve commit range '$RANGE' (shallow clone, force-push, or fewer commits than expected)"
	exit 2
}

status=0
while read -r sha; do
	[ -n "$sha" ] || continue
	if git log -1 --format=%B "$sha" | grep -qiE "$BANNED_PATTERN"; then
		echo "::error::Commit $sha message matches banned pattern:"
		git log -1 --format='  %h %s' "$sha"
		git log -1 --format=%B "$sha" | grep -niE "$BANNED_PATTERN" | sed 's/^/    /'
		status=1
	fi
done <<< "$shas"

[ "$status" -eq 0 ] && echo "Commit messages OK ($RANGE)"
exit "$status"
