<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Filament\Resources\FeedbackResource\Pages;

use Atendwa\Feedback\Actions\AddComment;
use Atendwa\Feedback\Filament\Actions\StatusActions;
use Atendwa\Feedback\Filament\Resources\FeedbackResource;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Support\Toast;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Throwable;

class ViewFeedback extends ViewRecord
{
    protected static string $resource = FeedbackResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')->label(__('feedback::feedback.actions.back'))->icon('heroicon-o-arrow-left')->color('gray')
                ->url(FeedbackResource::getUrl('index')),
            $this->commentAction('reply', __('feedback::feedback.actions.reply'), 'heroicon-o-paper-airplane', internal: false)
                ->visible(fn (): bool => Gate::allows('respond', Feedback::class) && $this->feedback()->canBeRepliedTo())
                ->modalDescription(__('feedback::feedback.actions.reply_description')),
            $this->commentAction('note', __('feedback::feedback.actions.note'), 'heroicon-o-lock-closed', internal: true)
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('respond', Feedback::class))
                ->modalDescription(__('feedback::feedback.actions.note_description')),
            StatusActions::resolve($this->feedback(...)),
            StatusActions::reopen($this->feedback(...)),
        ];
    }

    /**
     * @throws LogicException
     */
    private function feedback(): Feedback
    {
        $record = $this->getRecord();

        throw_if(! $record instanceof Feedback, LogicException::class);

        return $record;
    }

    private function commentAction(string $name, string $label, string $icon, bool $internal): Action
    {
        return Action::make($name)->label($label)->icon($icon)->slideOver()
            ->schema([Textarea::make('body')->label($internal ? __('feedback::feedback.fields.note') : __('feedback::feedback.fields.reply'))->required()->rows(6)->maxLength(5000)])
            ->action(function (array $data) use ($internal): void {
                try {
                    app(AddComment::class)->execute(
                        $this->feedback(),
                        Arr::string($data, 'body'),
                        auth()->user(),
                        $internal,
                    );
                    $this->feedback()->unsetRelation('comments');
                    Toast::success($internal ? __('feedback::feedback.actions.note_added') : __('feedback::feedback.actions.reply_sent'));
                } catch (Throwable $throwable) {
                    Toast::error($throwable);
                }
            });
    }
}
