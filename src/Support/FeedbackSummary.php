<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Support;

use Atendwa\Feedback\Models\Feedback;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;

final class FeedbackSummary
{
    public static function section(string $viewer): Section
    {
        return Section::make(__('feedback::feedback.inbox.feedback'))->columns(['default' => 1, 'md' => 2, 'xl' => 3])->schema([
            TextEntry::make('reference')->label(__('feedback::feedback.fields.reference'))->state(fn (Feedback $record): string => $record->reference()),
            TextEntry::make('status')->label(__('feedback::feedback.fields.status'))->badge(),
            TextEntry::make('category')->label(__('feedback::feedback.fields.category'))->placeholder(__('feedback::feedback.inbox.no_category')),
            TextEntry::make('submitter')->label(__('feedback::feedback.fields.from'))
                ->state(fn (Feedback $record): string => $record->submitterName())
                ->icon(fn (Feedback $record): string => Labels::ANONYMITY_ICON[(int) $record->is_anonymous])
                ->hint(fn (Feedback $record): ?string => Labels::anonymity($record->is_anonymous && $viewer === 'staff', 'anonymous_hint')),
            TextEntry::make('wants_replies')->label(__('feedback::feedback.fields.replies'))
                ->state(fn (Feedback $record): string => $record->wants_replies ? __('feedback::feedback.inbox.wants_replies') : __('feedback::feedback.inbox.opted_out'))
                ->badge()->color(fn (Feedback $record): string => Labels::REPLIES_COLOUR[(int) $record->wants_replies]),
            TextEntry::make('created_at')->label(__('feedback::feedback.fields.sent'))->since()->dateTimeTooltip(),
        ]);
    }
}
