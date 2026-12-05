---
name: update-dependencies
description: Update Composer dependencies safely, including security advisories. Use when asked to bump packages, fix a composer audit finding, or when the weekly update workflow fails.
---

# /update-dependencies

A weekly workflow (`.github/workflows/dependency-update.yml`) does routine updates. Do this by hand only when it fails or an advisory cannot wait.

## Steps

Work on PHP 8.4, the version the workflow uses, so the lock does not pick up packages that need a newer PHP. Use a branch named `chore/<what>`:

```bash
composer update --no-scripts --no-plugins --no-install
```

Install the result and look for known advisories:

```bash
composer install
```

```bash
composer audit
```

Then run the `verify-changes` skill and open a pull request containing `composer.lock`.

## Guardrails

- If Composer cannot resolve because of a security advisory, report it to the maintainer. Do not turn off advisory blocking to get past it.
- Change constraints in `composer.json` only when asked. They affect every application that installs the package; the lock file does not.
- A new major version of a dependency is a separate, deliberate change.
- Do not push to `chore/auto-dependency-update`. The workflow overwrites it.
