# Changelog

All notable changes to `atendwa/filament-feedback` are documented here, in the form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.2.1] - 2026-12-27

### Security

- What people write is plain text in every mail and panel notification. Before, a visitor could put a link or a picture from another site in the
  mails and notifications your staff receive. Scripts could not run. Update if your feedback page is public.

## [1.2.0] - 2026-12-26

### Added

- The plugin and the config choose the parent item, label, icons and address of the pages, and whether they are in the menu, beside the cluster, group and
  sort. `for:` chooses the page, so "My feedback" can be placed too.
- `navigationSort()`, as Filament names it. `sort()` still works.

### Changed

- What is set on the plugin holds for its own panel only. Before, it was written into the config, and the last panel decided for all.

### Fixed

- The email that alerts the team links to a panel that has the inbox. Before, it failed to send when the default panel had none, as with separate panels for
  staff and members.

## [1.1.0] - 2026-12-25

- The public form and conversations are styled without a custom theme. The public page uses the default panel's theme and
  colours when `feedback.public.vite` is empty.
- All text, including emails, can be translated.
- New settings: `feedback.reference_prefix` and `feedback.public.enabled`.
- The config, translations and views can be published.
- Messages no longer start with a blank line.
- Fixed a crash on PHP 8.3 with early Laravel 12 releases when `feedback.notify_email` was set.
- The actions (`SubmitFeedback`, `AddComment`, `AnnounceComment`, `ChangeStatus`) are called with `execute()` instead of
  `handle()`.

## [1.0.0] - 2026-11-11

- First release: public form, staff inbox with replies, notes, resolve and reopen, "My feedback", email and in-app
  notifications, configurable user model, public page branding and navigation.

[1.2.0]: https://github.com/atendwa/filament-feedback/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/atendwa/filament-feedback/compare/v1.0.4...v1.1.0
[1.0.0]: https://github.com/atendwa/filament-feedback/releases/tag/v1.0.0
