<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Support;

final class Labels
{
    public const array ANONYMITY_ICON = [0 => 'heroicon-o-user', 1 => 'heroicon-o-eye-slash'];

    public const array REPLIES_COLOUR = [0 => 'gray', 1 => 'success'];

    public static function anonymity(bool $anonymous, string $key = 'anonymous'): ?string
    {
        if (! $anonymous) {
            return null;
        }

        return __('feedback::feedback.inbox.' . $key);
    }
}
