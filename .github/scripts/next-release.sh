#!/usr/bin/env bash
# Print the next patch version for an automated, dependency-only release.
#
# Usage: next-release.sh <target-commit>
# Needs full history and tags.
#
# Exit 0, prints vX.Y.Z : release this version
# Exit 0, prints nothing: target is already tagged
# Exit 3                : declined, a person must choose the version
# Exit 1 or 2           : error
set -euo pipefail

target="${1:-}"
if [[ -z "$target" ]]; then
    echo "usage: next-release.sh <target-commit>" >&2
    exit 2
fi

semver='^v(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$'

# Paths that change what applications installing the package receive.
consumer_paths=(src config composer.json)

git rev-parse --verify --quiet "${target}^{commit}" >/dev/null || {
    echo "unknown commit: $target" >&2
    exit 1
}

all_tags="$(git tag --list 'v*' --sort=-v:refname)"
latest="$(grep -E "$semver" <<<"$all_tags" | head -n 1 || true)"

if [[ -z "$latest" ]]; then
    echo "declined: no vX.Y.Z tag exists yet" >&2
    exit 3
fi

if git tag --points-at "$target" | grep -qE "$semver"; then
    echo "already released: $target is tagged" >&2
    exit 0
fi

if ! git merge-base --is-ancestor "$latest" "$target"; then
    echo "declined: latest tag $latest is not an ancestor of $target" >&2
    exit 3
fi

if ! git diff --quiet "$latest" "$target" -- "${consumer_paths[@]}"; then
    echo "declined: unreleased changes since $latest in: ${consumer_paths[*]}" >&2
    exit 3
fi

[[ "$latest" =~ $semver ]]
echo "v${BASH_REMATCH[1]}.${BASH_REMATCH[2]}.$((BASH_REMATCH[3] + 1))"
