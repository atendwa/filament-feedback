<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Notifications;

use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Models\FeedbackComment;
use Atendwa\Feedback\Support\PlainText;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use RuntimeException;

class FeedbackReplied extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Feedback $feedback, public FeedbackComment $comment, public bool $resolved = false) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof Model ? ['mail', 'database'] : ['mail'];
    }

    /**
     * @throws RuntimeException
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('feedback::feedback.mail.' . $this->kind() . '_subject', ['reference' => $this->feedback->reference()]))
            ->markdown('notifications::email', ['greeting' => PlainText::forMail(__('feedback::feedback.mail.' . $this->kind() . '_greeting', ['title' => $this->feedback->title]))])
            ->line(PlainText::forMail(Str::limit($this->comment->body, 300)))
            ->action(__('feedback::feedback.mail.read_and_reply'), $this->feedback->threadUrl());
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title(__('feedback::feedback.mail.' . $this->kind() . '_notice', ['reference' => $this->feedback->reference()]))
            ->body(PlainText::escape(Str::limit($this->comment->body, 120)))
            ->getDatabaseMessage();
    }

    private function kind(): string
    {
        return $this->resolved ? 'resolved' : 'replied';
    }
}
