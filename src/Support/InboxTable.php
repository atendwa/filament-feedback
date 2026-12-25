<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Support;

use Atendwa\Feedback\Enums\Status;
use Atendwa\Feedback\Models\Feedback;
use Closure;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class InboxTable
{
    public static function configure(Table $table, Closure $url): Table
    {
        return $table
            ->defaultSort('last_activity_at', 'desc')
            ->columns(self::columns())
            ->filters(self::filters())
            ->recordUrl($url);
    }

    /**
     * @return array<int, TextColumn|IconColumn>
     */
    private static function columns(): array
    {
        return [
            self::referenceColumn(),
            self::submitterColumn(),
            TextColumn::make('category')->label(__('feedback::feedback.fields.category'))->badge()->color('gray')->toggleable(),
            TextColumn::make('title')
                ->label(__('feedback::feedback.fields.title'))
                ->searchable()
                ->limit(50)
                ->weight('medium')
                ->description(fn (Feedback $record): string => str($record->message)->limit(70)->toString()),
            TextColumn::make('status')->label(__('feedback::feedback.fields.status'))->badge()->sortable(),
            self::repliesColumn(),
            self::messagesColumn(),
            TextColumn::make('last_activity_at')->label(__('feedback::feedback.fields.last_activity'))->since()->sortable(),
        ];
    }

    private static function referenceColumn(): TextColumn
    {
        return TextColumn::make('reference')
            ->label(__('feedback::feedback.fields.reference'))
            ->state(fn (Feedback $record): string => $record->reference())
            ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy(
                'id',
                $direction === 'desc' ? 'desc' : 'asc',
            ))
            ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(
                'id',
                (int) preg_replace('/\D/', '', $search),
            ));
    }

    private static function submitterColumn(): TextColumn
    {
        return TextColumn::make('submitter')
            ->label(__('feedback::feedback.fields.from'))
            ->sortable(condition: false)
            ->searchable(condition: false)
            ->state(fn (Feedback $record): string => $record->submitterName())
            ->icon(fn (Feedback $record): string => Labels::ANONYMITY_ICON[(int) $record->is_anonymous])
            ->description(fn (Feedback $record): ?string => Labels::anonymity($record->is_anonymous));
    }

    private static function repliesColumn(): IconColumn
    {
        return IconColumn::make('wants_replies')
            ->label(__('feedback::feedback.fields.replies'))
            ->boolean()
            ->trueIcon('heroicon-o-chat-bubble-left-right')
            ->falseIcon('heroicon-o-no-symbol')
            ->trueColor('success')
            ->falseColor('gray')
            ->tooltip(fn (Feedback $record): string => $record->wants_replies ? __('feedback::feedback.inbox.wants_replies') : __('feedback::feedback.inbox.opted_out'));
    }

    private static function messagesColumn(): TextColumn
    {
        return TextColumn::make('comments_count')
            ->label(__('feedback::feedback.fields.messages'))
            ->searchable(condition: false)
            ->counts([
                'comments' => fn (Builder $comments) => $comments->where('is_internal', operator: false),
            ])
            ->badge()
            ->color('gray')
            ->alignCenter();
    }

    /**
     * @return array<int, Filter|SelectFilter|TernaryFilter>
     */
    private static function filters(): array
    {
        return [
            Filter::make('needs_attention')
                ->label(__('feedback::feedback.inbox.needs_attention'))
                ->toggle()
                ->query(fn (Builder $query): Builder => $query->where('status', Status::Open)),
            SelectFilter::make('status')->label(__('feedback::feedback.fields.status'))->options(Status::class)->multiple(),
            SelectFilter::make('category')->label(__('feedback::feedback.fields.category'))->options(fn (): array => Feedback::categories()),
            TernaryFilter::make('is_anonymous')->label(__('feedback::feedback.inbox.anonymous')),
            TernaryFilter::make('wants_replies')->label(__('feedback::feedback.inbox.wants_replies')),
        ];
    }
}
