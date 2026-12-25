<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Support;

use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use RuntimeException;
use Throwable;

final class Toast
{
    public static function success(string $title): void
    {
        Notification::make()->title($title)->success()->send();
    }

    public static function error(Throwable $throwable): void
    {
        $readable = $throwable::class === RuntimeException::class || $throwable instanceof AuthorizationException;

        if (! $readable) {
            report($throwable);
        }

        Notification::make()
            ->title(__('feedback::feedback.errors.failed'))
            ->body($readable ? $throwable->getMessage() : __('feedback::feedback.errors.failed_help'))
            ->danger()
            ->persistent()
            ->send();
    }
}
