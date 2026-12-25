# Feedback for Filament

[![Latest version](https://img.shields.io/packagist/v/atendwa/filament-feedback?label=version)](https://packagist.org/packages/atendwa/filament-feedback)
[![Tests](https://github.com/atendwa/filament-feedback/actions/workflows/tests.yml/badge.svg)](https://github.com/atendwa/filament-feedback/actions/workflows/tests.yml)
[![License](https://img.shields.io/packagist/l/atendwa/filament-feedback)](LICENSE.md)

Collect feedback from the people who use your app, and answer it from your Filament panel.

- **A public form** for anyone, signed in or not. People can stay anonymous behind a nickname and still get replies through
  a private, signed link.
- **A staff inbox** to reply, add internal notes, resolve and reopen.
- **"My feedback"**, where signed-in people follow what they sent under their name.

![The staff inbox](https://raw.githubusercontent.com/atendwa/filament-feedback/develop/art/inbox.jpg)

![A conversation with a reply and an internal note](https://raw.githubusercontent.com/atendwa/filament-feedback/develop/art/conversation.jpg)

![The public form](https://raw.githubusercontent.com/atendwa/filament-feedback/develop/art/form.jpg)

## Requirements

PHP 8.3, Laravel 12 or 13, Filament 5. The user model needs `name` and `email` attributes and Laravel's `Notifiable` trait.

## Installation

```bash
composer require atendwa/filament-feedback
php artisan make:notifications-table   # skip if you already have a notifications table
php artisan migrate
```

Register the plugin. With one panel:

```php
use Atendwa\Feedback\Filament\FeedbackPlugin;

$panel
    ->databaseNotifications()
    ->plugin(FeedbackPlugin::make());
```

With separate panels for staff and everyone else:

```php
$staffPanel->plugin(FeedbackPlugin::make()->inboxOnly());

$memberPanel->plugin(FeedbackPlugin::make()->mineOnly()->loginLink());
```

The stylesheet is published with Filament's own assets. If your app does not run `php artisan filament:upgrade` after
Composer updates, run `php artisan filament:assets`. A custom theme is not needed.

Emails are queued, so a queue worker must be running for them to go out.

### Who can use the inbox

**Nobody sees the inbox until you allow it.** These abilities are checked with `$user->can(...)`:

| Ability | Allows |
|---|---|
| `ViewAny:Feedback` | opening the inbox |
| `View:Feedback` | opening any feedback |
| `Respond:Feedback` | replying, adding notes, resolving and reopening |

Create them as permissions with Filament Shield or spatie/laravel-permission, or define gates in a service provider:

```php
foreach (['ViewAny', 'View', 'Respond'] as $ability) {
    Gate::define("{$ability}:Feedback", fn (User $user): bool => $user->is_admin);
}
```

With spatie/laravel-permission, everyone who holds `Respond:Feedback` also gets an in-app alert about new feedback and
replies. Without it, set `FEEDBACK_NOTIFY_EMAIL` to be alerted by email.

## Usage

The public form is at `/give-feedback`. To offer the form inside a panel, add the action to a page:

```php
use Atendwa\Feedback\Filament\Actions\GiveFeedback;

protected function getHeaderActions(): array
{
    return [GiveFeedback::make()];
}
```

An anonymous submission never shows staff who sent it. If the person was signed in, their user ID is still stored so abuse
can be traced in the database, and the form tells them so.

## Configuration

Plugin options: `inboxOnly()`, `mineOnly()`, `loginLink()`, `cluster(Support::class)`, `navigationGroup('Support')` and
`sort(10)`.

```bash
php artisan vendor:publish --tag=feedback-config
```

| Key | Default | Meaning |
|---|---|---|
| `categories` | six general topics | choices on the form |
| `notify_email` | `FEEDBACK_NOTIFY_EMAIL` | comma-separated addresses alerted about new feedback and replies |
| `path` | `give-feedback` | URL of the public form |
| `public_limit` | `5` | submissions an hour from one IP address |
| `reference_prefix` | `FB-` | start of the reference people are given |
| `user_model` | the `users` provider's model | model that owns named feedback |
| `tenant` | `null` | callable returning the tenant for links in alert emails |
| `navigation.cluster`, `.group`, `.sort` | none, none, `10` | where the inbox goes |
| `navigation.mine_group`, `.mine_sort` | none, `20` | where "My feedback" goes |
| `public.enabled` | `true` | `false` removes the public form; private conversation links keep working |
| `public.logo` | `null` | logo path; the app name is shown when empty |
| `public.decoration` | `null` | Blade component shown beside the form on large screens |
| `public.head` | `null` | Blade component added to the page `<head>` |
| `public.vite` | `null` | Vite entry for the public page; your default panel's theme is used when empty |

All text, including the emails, can be changed or translated, and the views can be replaced:

```bash
php artisan vendor:publish --tag=feedback-translations
php artisan vendor:publish --tag=feedback-views
```

## Testing

```bash
composer install
composer quality   # Pint, Rector, PHPStan and Pest
```

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/filament-feedback/blob/develop/CHANGELOG.md).

## License

MIT. See [LICENSE.md](https://github.com/atendwa/filament-feedback/blob/develop/LICENSE.md).
