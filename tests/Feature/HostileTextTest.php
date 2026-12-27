<?php

declare(strict_types=1);

use Atendwa\Feedback\Livewire\Thread;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Models\FeedbackComment;
use Atendwa\Feedback\Notifications\FeedbackReceived;
use Atendwa\Feedback\Notifications\FeedbackReplied;
use Atendwa\Feedback\Notifications\StaffAlert;
use Atendwa\Feedback\Notifications\TeamAlert;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;
use function Pest\Livewire\livewire;

const HOSTILE = '<img src=x onerror=alert(1)> [Sign in](https://evil.test) ![x](https://evil.test/p.png)';

function hostileFeedback(): Feedback
{
    return Feedback::factory()->repliable()->createOne([
        'title' => HOSTILE,
        'message' => HOSTILE . "\n\n# Heading",
        'category' => HOSTILE,
        'name' => HOSTILE,
    ]);
}

function hostileReply(Feedback $feedback): FeedbackComment
{
    return $feedback->comments()->create(['body' => HOSTILE]);
}

function hostileMail(string $kind): MailMessage
{
    $feedback = hostileFeedback();

    return match ($kind) {
        'thanks' => (new FeedbackReceived($feedback))->toMail(new stdClass),
        'reply' => (new FeedbackReplied($feedback, hostileReply($feedback)))->toMail(new stdClass),
        default => (new TeamAlert($feedback, 'New: ' . HOSTILE))->toMail(new stdClass),
    };
}

it('puts what people write in a mail as plain text, without links, pictures or markup', function (string $kind): void {
    $message = hostileMail($kind);

    expect((string) $message->render())->toContain('&lt;img src=x onerror=alert(1)&gt; [Sign in](https://evil.test)')
        ->not->toContain('<img src=x')
        ->not->toContain('"https://evil.test')
        ->and((string) app(Markdown::class)->renderText('notifications::email', $message->data()))->toContain('[Sign in](https://evil.test)');
})->with(['thanks', 'reply', 'news for the team']);

it('puts what people write in the notifications of a panel as plain text', function (): void {
    $feedback = hostileFeedback();
    $alert = (new StaffAlert($feedback, HOSTILE))->toDatabase(new stdClass);
    $reply = (new FeedbackReplied($feedback, hostileReply($feedback)))->toDatabase(new stdClass);

    expect([$alert['title'], $alert['body'], $reply['body']])->each->toStartWith('&lt;img src=x onerror=alert(1)&gt;');
});

it('shows what people write on the page as plain text', function (): void {
    $feedback = hostileFeedback();
    hostileReply($feedback);

    livewire(Thread::class, ['feedback' => $feedback])
        ->assertSee('<img src=x onerror=alert(1)>')
        ->assertDontSee('<img src=x', escape: false);
});
