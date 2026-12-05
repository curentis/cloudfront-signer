# AGENTS.md

Shared instructions for any AI coding agent (and any new contributor) working in this repository.

## What this is

`curentis/cloudfront-signer` is a Laravel package that generates AWS CloudFront signed URLs.
It is a **library**, published on Packagist from git tags. This repository is public.

## Layout

| Path | Contents |
|---|---|
| `src/Contracts/Signer.php` | Public interface. Changing its signature is a breaking change. |
| `src/CloudFrontSigner.php` | Implementation on top of the AWS SDK |
| `src/CloudFrontSignerServiceProvider.php` | Container bindings, config publishing |
| `src/Facades/` | Laravel facade |
| `config/cloudfront-signer.php` | Published config and environment variable names |
| `tests/` | Pest tests on Orchestra Testbench |
| `.github/workflows/` | CI and scheduled maintenance |
| `.agents/skills/` | Step-by-step task guides (Agent Skills format) |

## Setup and verification

```bash
composer install
```

Run all three before saying a change is done:

```bash
composer test
```

```bash
composer phpstan
```

```bash
vendor/bin/pint --test
```

`composer pint` rewrites files to fix style. PHPStan runs at level 10 over `src/`.

If you change `.github/scripts/`, also run `bash .github/scripts/test-next-release.sh`.

The committed `composer.lock` needs PHP 8.4.1 or newer to install. On PHP 8.2 or 8.3, run `composer update` instead, as CI does, and do not commit the resulting lock file.

## Code conventions

- `declare(strict_types=1);` in every PHP file. Style is the Laravel preset plus the rules in `pint.json`.
- Source must run on PHP 8.2 and on Laravel 11, 12 and 13. Do not use newer language features.
- New behaviour needs a Pest test in `tests/features/`.
- Public API changes need a README update.

## Security rules

This package decides who can download private content. Treat these as hard rules.

- Never log, print, or put into an exception message a private key or a signed URL.
- Never commit a real key or key pair ID. `tests/fixtures/dummy.pem` is a throwaway test key and must stay one.
- A change to expiry or signing logic needs a test that asserts the exact value expected from the documented behaviour, not whatever the code currently produces.
- Do not add runtime dependencies without a clear need.
- Do not describe an unfixed vulnerability in an issue, PR, commit message or committed file. Tell the maintainer privately.

## Git and pull requests

- Branch from `main`, named after the work: `fix/…`, `feat/…`, `chore/…`, `docs/…`.
- `main` accepts squash-merged pull requests only, with the required checks passing on an up-to-date branch.
- Required checks are matched by job name (`pint` and the `test (<php>, <laravel>)` matrix). Renaming a job or changing the matrix blocks every merge until the repository ruleset is updated.
- Commit with a GitHub no-reply email address (see `.github/CONTRIBUTING.md`).
- A scheduled workflow deletes branches that have no open PR and no commits for about two weeks.

## Releases and changelog

- There is no `CHANGELOG.md`. The changelog is the GitHub Releases page, with notes generated from merged PR titles. Write PR titles as changelog lines.
- Versions are `vMAJOR.MINOR.PATCH` tags following semantic versioning. `composer.json` has no `version` field.
- Packagist publishes from the tag.

## Gotchas

- `composer.lock` is for this repository's development only. Applications that install the package ignore it, and CI resolves its own versions with `composer update`.
- `illuminate/support` is declared as `>=11.0` with no upper bound, so a new Laravel major is accepted before CI has tested it.
- The CI test matrix lists Laravel versions but `run-tests.yml` never applies `matrix.laravel`, so a green matrix does not prove support for each Laravel major.
- Automation and its one-time setup are described in `docs/automation.md`.

## Skills

Read the matching guide before the task. Each is a `SKILL.md` under `.agents/skills/`. `.claude/skills/` holds symlinks to them; on Windows without symlink support, read the originals.

| Skill | Use when |
|---|---|
| `verify-changes` | Checking any change before commit or PR |
| `update-dependencies` | Updating Composer packages or handling a security advisory |
| `release` | Publishing a version or explaining the automated release |
