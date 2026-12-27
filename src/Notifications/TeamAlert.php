<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Notifications;

use Atendwa\Feedback\Filament\FeedbackPlugin;
use Atendwa\Feedback\Filament\Resources\FeedbackResource;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Support\PlainText;
use Atendwa\Feedback\Support\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class TeamAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Feedback $feedback, public string $headline) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [
            'mail',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $panel = FeedbackPlugin::inboxPanel()?->getId();

        $message = (new MailMessage)
            ->subject($this->headline)
            ->markdown('notifications::email', ['greeting' => PlainText::forMail($this->headline)])
            ->line($this->feedback->category !== null ? PlainText::forMail(__('feedback::feedback.mail.topic', ['topic' => $this->feedback->category])) : __('feedback::feedback.mail.no_topic'))
            ->line(PlainText::forMail('"' . Str::limit($this->feedback->message, 300) . '"'))
            ->line($this->feedback->wants_replies ? __('feedback::feedback.mail.wants_replies') : __('feedback::feedback.mail.opted_out'));

        return blank($panel) ? $message : $message->action(
            __('feedback::feedback.mail.open'),
            FeedbackResource::getUrl('view', ['record' => $this->feedback], panel: $panel, tenant: Tenant::resolve()),
        );
    }
}
