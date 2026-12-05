#!/usr/bin/env bash
# Tests for next-release.sh. Builds throwaway repositories; touches nothing else.
set -euo pipefail

script="$(cd "$(dirname "$0")" && pwd)/next-release.sh"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
failures=0

export GIT_CONFIG_GLOBAL=/dev/null GIT_CONFIG_SYSTEM=/dev/null
export GIT_AUTHOR_NAME=test GIT_AUTHOR_EMAIL=test@example.invalid
export GIT_COMMITTER_NAME=test GIT_COMMITTER_EMAIL=test@example.invalid

commit() { # path
    mkdir -p "$(dirname "$1")"
    echo "$RANDOM$RANDOM" >>"$1"
    git add -A
    git commit -qm "change $1"
}

new_repo() { # name
    git init -q -b main "$work/$1"
    cd "$work/$1"
    commit composer.json
    commit src/a.php
    commit composer.lock
}

check() { # label expected-status expected-output
    local out status=0
    out="$(bash "$script" HEAD 2>/dev/null)" || status=$?
    if [[ "$status" == "$2" && "$out" == "$3" ]]; then
        echo "ok   $1"
    else
        echo "FAIL $1: status=$status output='$out' (wanted status=$2 output='$3')"
        failures=$((failures + 1))
    fi
}

new_repo no-tag
check "declines without any tag" 3 ""

new_repo lock-only
git tag v1.3.3
commit composer.lock
check "bumps patch for a lock-only change" 0 "v1.3.4"

new_repo double-digits
git tag v1.2.9
commit composer.lock
git tag v1.2.10
commit composer.lock
check "orders versions numerically" 0 "v1.2.11"

new_repo ignores-other-tags
git tag v1.0.0
git tag v9.0.0-beta.1
git tag nightly
commit composer.lock
check "ignores pre-release and other tags" 0 "v1.0.1"

new_repo already
git tag v1.0.0
check "does nothing when target is tagged" 0 ""

for path in src/a.php config/c.php composer.json; do
    new_repo "unreleased-${path//\//-}"
    git tag v1.0.0
    commit "$path"
    commit composer.lock
    check "declines with unreleased $path" 3 ""
done

new_repo docs-only
git tag v1.0.0
commit README.md
commit composer.lock
check "allows unreleased non-package changes" 0 "v1.0.1"

new_repo diverged
git tag v1.0.0
git switch -qc side
commit composer.lock
git tag v1.1.0
git switch -q main
commit composer.lock
check "declines when latest tag is not an ancestor" 3 ""

if ((failures)); then
    echo "$failures test(s) failed"
    exit 1
fi
echo "all tests passed"
