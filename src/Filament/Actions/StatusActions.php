<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Filament\Actions;

use Atendwa\Feedback\Actions\ChangeStatus;
use Atendwa\Feedback\Enums\Status;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Support\Toast;
use Atendwa\Feedback\Support\Users;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Throwable;

final class StatusActions
{
    /**
     * @param  Closure(): Feedback  $feedback
     */
    public static function resolve(Closure $feedback): Action
    {
        return Action::make('resolve')->label(__('feedback::feedback.actions.resolve'))->icon('heroicon-o-check-circle')->color('gray')
            ->visible(fn (): bool => Gate::allows('respond', Feedback::class) && $feedback()->status === Status::Open)
            ->modalDescription(fn (): string => $feedback()->wants_replies ? __('feedback::feedback.actions.resolve_description') : __('feedback::feedback.actions.resolve_internal_description'))
            ->schema([Textarea::make('comment')->label(__('feedback::feedback.fields.comment'))->required()->rows(6)->maxLength(5000)])
            ->action(function (array $data) use ($feedback): void {
                try {
                    $staff = Users::current();

                    throw_if(! $staff instanceof Model, LogicException::class);

                    app(ChangeStatus::class)->resolve(
                        $feedback(),
                        Arr::string($data, 'comment'),
                        $staff,
                    );
                    $feedback()->unsetRelation('comments');
                    Toast::success(__('feedback::feedback.actions.resolved'));
                } catch (Throwable $throwable) {
                    Toast::error($throwable);
                }
            });
    }

    /**
     * @param  Closure(): Feedback  $feedback
     */
    public static function reopen(Closure $feedback): Action
    {
        return Action::make('reopen')->label(__('feedback::feedback.actions.reopen'))->icon('heroicon-o-arrow-path')->color('gray')->requiresConfirmation()
            ->visible(fn (): bool => Gate::allows('respond', Feedback::class) && $feedback()->status === Status::Resolved)
            ->action(function () use ($feedback): void {
                app(ChangeStatus::class)->reopen($feedback());
                Toast::success(__('feedback::feedback.actions.reopened'));
            });
    }
}
