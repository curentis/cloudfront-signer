---
name: release
description: Publish a new version or explain and troubleshoot the automated patch release. Use when asked to release, tag, write release notes or a changelog, or when the release workflow fails.
---

# /release

## Facts

- No `CHANGELOG.md`. GitHub Releases with generated notes are the changelog.
- Tags are `vMAJOR.MINOR.PATCH`. Packagist publishes from the tag. `composer.json` has no version field.
- `.github/workflows/release.yml` publishes a patch release after the weekly dependency PR merges. It declines when `src/`, `config/` or `composer.json` changed since the last release, because a person has to choose that version number.

## Manual release

Ask the maintainer to confirm the version number before publishing. A published tag reaches every user of the package.

- Patch: fixes only. Minor: new backwards-compatible behaviour. Major: anything that can break a caller.

Find the current version:

```bash
gh release view --json tagName --jq .tagName
```

Publish from an up-to-date `main` whose checks pass, replacing the version:

```bash
gh release create vX.Y.Z --target main --generate-notes --latest
```

## Guardrails

- Never move, delete or reuse a published tag. Publish a new patch instead.
- Check the account `gh` is using before any write: `gh auth status`.

## Troubleshooting the automation

| Symptom | Cause |
|---|---|
| Dependency workflow fails at the token step | The GitHub App variable or secret is missing. See `docs/automation.md`. |
| PR opens but never merges | A required check failed, `main` moved ahead, or auto-merge is disabled in repository settings. |
| Release job says it declined | Unreleased source or constraint changes exist. Release manually. |
