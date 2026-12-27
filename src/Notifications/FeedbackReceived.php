<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Notifications;

use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Support\PlainText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use RuntimeException;

class FeedbackReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Feedback $feedback) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [
            'mail',
        ];
    }

    /**
     * @throws RuntimeException
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('feedback::feedback.mail.received_subject', ['reference' => $this->feedback->reference()]))
            ->greeting(__('feedback::feedback.mail.received_greeting'))
            ->line(PlainText::forMail('"' . $this->feedback->title . '"'))
            ->line(__('feedback::feedback.mail.received_link'))
            ->action(__('feedback::feedback.mail.received_open'), $this->feedback->threadUrl())
            ->line($this->feedback->is_anonymous
                ? __('feedback::feedback.mail.received_anonymous', ['alias' => $this->feedback->alias])
                : __('feedback::feedback.mail.received_named'));
    }
}
