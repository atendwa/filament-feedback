---
title: Working on it, and releasing
summary: Checks, versions, and a first task.
kind: reference
---

```bash
composer install
npm install          # only to change the style
composer quality     # Pint, Rector, Sloppy, PHPStan and Pest
```

It takes about a minute. The tests bring their own small application. To see it on a real page, install the folder in a Filament app as a Composer `path` repository.

1. A branch from `develop`, and a pull request to it. CI runs the same checks, on Laravel 13 and 12, with a coverage minimum of 95 %, and PHP Insights with a
   minimum of 90.
2. Write it under `Unreleased` in `CHANGELOG.md`.
3. When it is time to release, rename `Unreleased` to `[1.3.0] - 2027-01-31`, with the right version and date, and merge `develop` into `main`.
   `.github/workflows/release.yml` then makes the tag and the release, and Packagist reads the tag.

Merge every branch of the release into `develop` first: merging into `main` without a new version releases nothing. GitHub allows only merge commits here,
because a squash makes the next release conflict with itself.

## Take care with

- **Migrations.** They run in applications by themselves. Never change one that was released: add another.
- **Text.** A key in `resources/lang` that is renamed breaks the translations people published. A test finds keys that are used but missing.
- **New folders at the top.** Add them to `.gitattributes`, or they end up in everyone's `vendor`.

## Undo

Never remove a release. Publish a higher version. Tables stay, so an older version must still work with them.

## Where to start

A safe first task: give the form in the panel the same limit as the public one. The limit is in `SubmitForm`, the action in `GiveFeedback`, and
the tests for both exist already.
