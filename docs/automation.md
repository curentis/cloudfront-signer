# Dependency update and release automation

## What runs

1. **Weekly Dependency Update** (Mondays, or run by hand): resolves a new `composer.lock`, installs it and runs tests, PHPStan and Pint, then opens a pull request from `chore/auto-dependency-update` with auto-merge on.
2. GitHub merges the pull request once the required checks pass.
3. **Automated Patch Release**: publishes the next patch version with generated notes. Packagist picks up the tag.

## One-time owner setup

Until this is done, the weekly run fails at "Open pull request" and nothing is merged or released.

1. Create a GitHub App owned by your account. Turn the webhook off. Repository permissions: **Contents: read and write**, **Pull requests: read and write**. Nothing else.
2. Install it on this repository only.
3. In repository **Settings → Environments**, create `release-automation`, or open it if a workflow run already created it (GitHub creates it with no restrictions). Before adding the secret, set deployment branches to `main` only. Do not add required reviewers, or the run will wait for a person.
4. In that environment add variable `RELEASE_APP_CLIENT_ID` (the App's client ID) and secret `RELEASE_APP_PRIVATE_KEY` (a private key generated for the App). Delete the downloaded key file afterwards.
5. In **Settings → General**, enable **Allow auto-merge**.
6. Run **Weekly Dependency Update** from the Actions tab and watch the first release.

## Behaviour to know about

- Applications that install this package ignore its `composer.lock`. These patch releases keep this repository current; they do not change what users receive.
- No release is made when `src/`, `config/` or `composer.json` have unreleased changes. The release run fails so that you notice; release manually.
- A failing check leaves the pull request open. The next weekly run with updates rebuilds the branch from `main`. If `main` moves while a pull request is open, it waits until that run. A pull request left idle is closed by the stale pull request workflow.
- Closing the bot's pull request does not reject an update: the next run proposes it again. To hold a package back, constrain it in `composer.json`; that change reaches every application installing the package and needs a manual release.
- Composer 2.9 and later refuse to resolve versions with known security advisories. If an advisory has no fixed version your constraints allow, the weekly run fails and nothing is updated until you act (see Composer's `audit` settings). The later `composer audit` step only warns.
- Auto-merge relies on the ruleset requiring no approvals. Requiring a review, including making `CODEOWNERS` match files, stops it.
- GitHub disables scheduled workflows in public repositories after 60 days without repository activity.

## Third-party actions

All are pinned to a commit SHA; Dependabot proposes updates. Checked on 2026-12-05.

| Action | Maintainer | Stars | Latest release used |
|---|---|---|---|
| `actions/checkout` | GitHub | 9.0k | v7.0.1 |
| `actions/upload-artifact` | GitHub | 4.3k | v7.0.2 |
| `actions/download-artifact` | GitHub | 1.9k | v8.0.2 |
| `actions/create-github-app-token` | GitHub | 0.9k | v3.4.0 |
| `shivammathur/setup-php` | Community, already used by CI | 3.3k | 2.40.0 |

The advisories published for `download-artifact` and `setup-php` affect older versions than these.
