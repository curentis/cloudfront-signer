---
name: verify-changes
description: Run this repository's checks (Pest tests, PHPStan, Pint style) and the automation script tests. Use before committing, opening a pull request, or reporting that a change works.
---

# /verify-changes

## Steps

Install dependencies if `vendor/` is missing:

```bash
composer install
```

Run each check and read its output:

```bash
composer test
```

```bash
composer phpstan
```

```bash
vendor/bin/pint --test
```

If you changed anything under `.github/scripts/`:

```bash
bash .github/scripts/test-next-release.sh
```

## Guardrails

- Report the real output. If a check was skipped or failed, say so.
- Fix style with `composer pint`, then run the checks again.
- Do not silence PHPStan with ignore rules or lower its level to get a pass.
- Do not edit a test's expected value just to match new output. Confirm the expected value from the documented behaviour first.
