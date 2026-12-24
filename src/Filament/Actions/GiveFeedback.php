<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Filament\Actions;

use Atendwa\Feedback\Actions\SubmitFeedback;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Support\Toast;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class GiveFeedback extends Action
{
    /**
     * @throws InvalidArgumentException
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->icon('heroicon-o-chat-bubble-left-right')
            ->label(__('feedback::feedback.give.label'))
            ->slideOver()
            ->color('gray')
            ->modalHeading(__('feedback::feedback.give.heading'))
            ->modalDescription(__('feedback::feedback.give.description'))
            ->modalSubmitActionLabel(__('feedback::feedback.give.submit'))
            ->schema($this->fields())
            ->action(fn (array $data) => $this->sendFeedback($data));
    }

    public static function getDefaultName(): string
    {
        return 'feedback';
    }

    /**
     * @return array<int, Component|Select|TextInput|Textarea|Radio|Toggle>
     *
     * @throws InvalidArgumentException
     */
    private function fields(): array
    {
        $anonymous = fn (Get $get): bool => (bool) $get('is_anonymous');

        return [
            Select::make('category')->label(__('feedback::feedback.fields.category'))->options(Feedback::categories())->native(condition: false),
            TextInput::make('title')->label(__('feedback::feedback.form.subject'))->required()->maxLength(120),
            Textarea::make('message')->label(__('feedback::feedback.form.message'))->required()->minLength(10)->maxLength(5000)->rows(6),
            $this->visibilityField(),
            $this->anonymityNotice()->visible($anonymous),
            Toggle::make('wants_replies')
                ->label(__('feedback::feedback.give.wants_replies'))
                ->live()
                ->helperText(__('feedback::feedback.give.wants_replies_help')),
            TextInput::make('contact_email')
                ->label(__('feedback::feedback.give.email'))
                ->email()
                ->helperText(__('feedback::feedback.give.email_help'))
                ->visible(fn (Get $get): bool => $anonymous($get) && (bool) $get('wants_replies')),
        ];
    }

    private function anonymityNotice(): Callout
    {
        return Callout::make(__('feedback::feedback.give.anonymity_heading'))
            ->description(__('feedback::feedback.give.anonymity_notice'))
            ->warning();
    }

    private function visibilityField(): Radio
    {
        return Radio::make('is_anonymous')
            ->label(__('feedback::feedback.form.visibility'))
            ->live()
            ->default(0)
            ->required()
            ->options([
                0 => __('feedback::feedback.form.named'),
                1 => __('feedback::feedback.form.anonymous'),
            ])
            ->descriptions([
                0 => __('feedback::feedback.give.named_help'),
                1 => __('feedback::feedback.form.anonymous_help'),
            ]);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function sendFeedback(array $data): void
    {
        try {
            $feedback = app(SubmitFeedback::class)->execute(
                [...$data, 'is_anonymous' => (bool) ($data['is_anonymous'] ?? false)],
                auth()->user(),
            );

            $this->thanks($feedback)->send();
        } catch (Throwable $throwable) {
            Toast::error($throwable);
        }
    }

    /**
     * @throws RuntimeException
     */
    private function thanks(Feedback $feedback): Notification
    {
        $notification = Notification::make()
            ->success()
            ->title(__('feedback::feedback.give.thanks'))
            ->body(__('feedback::feedback.give.reference', ['reference' => $feedback->reference()]));

        return $feedback->wants_replies && $feedback->is_anonymous
            ? $notification->persistent()
                ->body(__('feedback::feedback.give.save_link', ['reference' => $feedback->reference()]))
                ->actions([
                    Action::make('open')->label(__('feedback::feedback.give.open_link'))->url($feedback->threadUrl(), shouldOpenInNewTab: true),
                ])
            : $notification;
    }
}
