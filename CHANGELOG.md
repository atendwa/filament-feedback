# Changelog

## 1.1.0 (2026-12-25)

- The public form and conversations are styled without a custom theme. The public page uses the default panel's theme and
  colours when `feedback.public.vite` is empty.
- All text, including emails, can be translated.
- New settings: `feedback.reference_prefix` and `feedback.public.enabled`.
- The config, translations and views can be published.
- Messages no longer start with a blank line.
- Fixed a crash on PHP 8.3 with early Laravel 12 releases when `feedback.notify_email` was set.
- The actions (`SubmitFeedback`, `AddComment`, `AnnounceComment`, `ChangeStatus`) are called with `execute()` instead of
  `handle()`.

## 1.0.0 (2026-11-11)

- First release: public form, staff inbox with replies, notes, resolve and reopen, "My feedback", email and in-app
  notifications, configurable user model, public page branding and navigation.
