# atendwa/filament-feedback

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/filament-feedback/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/filament-feedback)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/filament-feedback/illuminate%2Fsupport?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/filament-feedback)
[![Filament](https://img.shields.io/packagist/dependency-v/atendwa/filament-feedback/filament%2Ffilament?label=filament&color=FDAE4B)](https://packagist.org/packages/atendwa/filament-feedback)
[![Release](https://img.shields.io/packagist/v/atendwa/filament-feedback?label=release&color=007EC6)](https://packagist.org/packages/atendwa/filament-feedback)
[![License](https://img.shields.io/packagist/l/atendwa/filament-feedback?label=license&color=97CA00)](https://github.com/atendwa/filament-feedback/blob/develop/LICENSE.md)
[![Tests](https://github.com/atendwa/filament-feedback/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/filament-feedback/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/filament-feedback/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/filament-feedback/actions/workflows/quality.yml)

Collects feedback from the people who use your application, and lets staff answer it from a Filament panel.

<img class="filament-hidden" src="https://raw.githubusercontent.com/atendwa/filament-feedback/develop/art/cover.jpg" alt="Feedback for Filament">

- **A public form** for anyone, signed in or not. People can stay anonymous behind a nickname and still get replies through
  a private, signed link.
- **A staff inbox** to reply, add internal notes, resolve and reopen.
- **"My feedback"**, where signed-in people follow what they sent under their name.

![The staff inbox](https://raw.githubusercontent.com/atendwa/filament-feedback/develop/art/inbox.jpg)

![A conversation with a reply and an internal note](https://raw.githubusercontent.com/atendwa/filament-feedback/develop/art/conversation.jpg)

![The public form](https://raw.githubusercontent.com/atendwa/filament-feedback/develop/art/form.jpg)

## Requirements

- PHP 8.3 or newer
- Laravel 12 or 13
- Filament 5.12.1 or newer
- a user model with `name` and `email` attributes and Laravel's `Notifiable` trait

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

`loginLink()` puts a link to the public form on the panel's sign-in page.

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

## Configuration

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
| `navigation.*` | | [where the pages go](#where-the-pages-go) |
| `public.enabled` | `true` | `false` removes the public form; private conversation links keep working |
| `public.logo` | `null` | logo path; the app name is shown when empty |
| `public.decoration` | `null` | Blade component shown beside the form on large screens |
| `public.head` | `null` | Blade component added to the page `<head>` |
| `public.vite` | `null` | Vite entry for the public page; your default panel's theme is used when empty |

### Where the pages go

```php
use Atendwa\Feedback\Filament\Resources\MyFeedbackResource;

FeedbackPlugin::make()
    ->cluster(Support::class)
    ->navigationSort(4)
    ->navigationGroup('Account', for: MyFeedbackResource::class);
```

| Method | Config key | Sets |
|---|---|---|
| `cluster()` | `navigation.cluster` | the cluster |
| `navigationGroup()` | `navigation.group` | the group |
| `navigationParentItem()` | `navigation.parent_item` | the item it goes below, in the same group |
| `navigationSort()` | `navigation.sort` | the order; `10` for the inbox, `20` for "My feedback" |
| `navigationLabel()` | `navigation.label` | the text in the menu |
| `navigationIcon()`, `activeNavigationIcon()` | `navigation.icon`, `navigation.active_icon` | the icons |
| `slug()` | `navigation.slug` | the address in the panel |
| `registerNavigation()` | `navigation.visible` | `false` hides it from the menu |

Without `for`, a method places the inbox, or "My feedback" on a panel with `mineOnly()`. In the config, the keys of "My feedback" start with `mine_`, such
as `navigation.mine_group`. The plugin's settings hold for its own panel and win over the config.

### Texts and views

All text, including the emails, can be changed or translated, and the views can be replaced:

```bash
php artisan vendor:publish --tag=feedback-translations
php artisan vendor:publish --tag=feedback-views
```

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

## Testing

```bash
composer install
composer quality
```

How it works inside is in the [Codebook](https://github.com/atendwa/filament-feedback/tree/develop/.codebook/chapters).

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/filament-feedback/blob/develop/CHANGELOG.md).

## License

MIT. See [LICENSE.md](https://github.com/atendwa/filament-feedback/blob/develop/LICENSE.md).
