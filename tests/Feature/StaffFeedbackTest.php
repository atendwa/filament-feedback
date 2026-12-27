<?php

declare(strict_types=1);

use Atendwa\Feedback\Actions\AddComment;
use Atendwa\Feedback\Actions\ChangeStatus;
use Atendwa\Feedback\Actions\SubmitFeedback;
use Atendwa\Feedback\Enums\Status;
use Atendwa\Feedback\Filament\Actions\GiveFeedback;
use Atendwa\Feedback\Filament\Resources\FeedbackResource;
use Atendwa\Feedback\Filament\Resources\FeedbackResource\Pages\ListFeedback;
use Atendwa\Feedback\Filament\Resources\FeedbackResource\Pages\ViewFeedback;
use Atendwa\Feedback\Filament\Resources\MyFeedbackResource;
use Atendwa\Feedback\Filament\Resources\MyFeedbackResource\Pages\ListMyFeedback;
use Atendwa\Feedback\Filament\Resources\MyFeedbackResource\Pages\ViewMyFeedback;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Models\FeedbackComment;
use Atendwa\Feedback\Notifications\FeedbackReplied;
use Atendwa\Feedback\Notifications\StaffAlert;
use Atendwa\Feedback\Notifications\TeamAlert;
use Atendwa\Feedback\Support\Tenant;
use Atendwa\Feedback\Support\Toast as ErrorToast;
use Atendwa\Feedback\Tests\Fixtures\User;
use Filament\Facades\Filament;
use Filament\Notifications\Notification as Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    usePanel(panelWith(FeedbackResource::class));
    Notification::fake();
});

it('shows staff the nickname of an anonymous submission and the name of a named one', function (): void {
    $named = Feedback::factory()
        ->for(User::factory()->create(['name' => 'Wanjiru Kamau']))
        ->create(['title' => 'Named']);
    $hidden = Feedback::factory()
        ->anonymous()
        ->for(User::factory()->create(['name' => 'Otieno Odhiambo']))
        ->create(['title' => 'Hidden']);

    $this->actingAs(staffMember('ViewAny:Feedback', 'View:Feedback'));

    livewire(ListFeedback::class)->assertCanSeeTableRecords([$named, $hidden])
        ->assertSee('Wanjiru Kamau')->assertSee($hidden->alias)->assertDontSee('Otieno Odhiambo');

    livewire(ViewFeedback::class, ['record' => $hidden->getRouteKey()])
        ->assertSee($hidden->alias)
        ->assertDontSee('Otieno Odhiambo');
});

it('keeps the inbox to people with the permission', function (): void {
    $this->actingAs(staffMember());

    expect(FeedbackResource::canViewAny())->toBeFalse();

    $this->actingAs(staffMember('ViewAny:Feedback'));

    expect(FeedbackResource::canViewAny())->toBeTrue();
});

it('lets staff reply, add internal notes and resolve with a comment', function (): void {
    $feedback = Feedback::factory()->repliable('guest@example.com')->create();
    $this->actingAs($staff = staffMember('ViewAny:Feedback', 'View:Feedback', 'Respond:Feedback'));

    livewire(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
        ->callAction('reply', ['body' => 'We are looking into it.'])->assertHasNoActionErrors()
        ->callAction('note', ['body' => 'Check the till logs.'])->assertHasNoActionErrors()
        ->callAction('resolve', ['comment' => 'Fixed on Monday.'])->assertHasNoActionErrors();

    $feedback->refresh();

    expect($feedback->status)->toBe(Status::Resolved)->and($feedback->closed_at)->not->toBeNull()
        ->and($feedback->comments()->count())->toBe(3);

    Notification::assertSentOnDemand(
        FeedbackReplied::class,
        fn (mixed $n, array $c, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'guest@example.com',
    );

    $this->get($feedback->threadUrl())
        ->assertOk()
        ->assertSee('We are looking into it.')
        ->assertDontSee('Check the till logs.');
});

it('refuses public replies when the submitter opted out but still takes notes', function (): void {
    $feedback = Feedback::factory()->create();
    $this->actingAs(staffMember('ViewAny:Feedback', 'View:Feedback', 'Respond:Feedback'));

    livewire(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
        ->assertActionHidden('reply')
        ->callAction('note', ['body' => 'Noted.'])->assertHasNoActionErrors();

    expect($feedback->comments()->where('is_internal', operator: true)->count())->toBe(1);
});

it("lists only a person's own named feedback and lets them reply in the system", function (): void {
    usePanel(panelWith(MyFeedbackResource::class));
    $me = staffMember();
    $mine = Feedback::factory()->for($me)->repliable()->create(['title' => 'Mine']);
    $anonymous = Feedback::factory()
        ->for($me)
        ->anonymous()
        ->create(['title' => 'Anonymous']);
    $theirs = Feedback::factory()
        ->for(User::factory()->create())
        ->create(['title' => 'Theirs']);

    $this->actingAs($me);

    livewire(ListMyFeedback::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$anonymous, $theirs]);

    expect(MyFeedbackResource::canView($anonymous))
        ->toBeFalse()
        ->and(MyFeedbackResource::canView($theirs))
        ->toBeFalse();

    livewire(ViewMyFeedback::class, ['record' => $mine->getRouteKey()])
        ->callAction('reply', ['body' => 'Thanks, one more thing.'])->assertHasNoActionErrors();

    expect($mine->comments()->where('is_from_submitter', operator: true)->count())->toBe(1);
});

it('gives signed-in people the feedback action with the anonymity choice', function (): void {
    usePanel(panelWith(MyFeedbackResource::class));
    $this->actingAs($user = staffMember());

    livewire(ListMyFeedback::class)
        ->callAction(GiveFeedback::class, ['title' => 'From the app', 'message' => 'Anonymous but wants replies.', 'is_anonymous' => 1, 'wants_replies' => true, 'contact_email' => 'me@example.com'])
        ->assertHasNoActionErrors();

    $feedback = Feedback::query()->firstOrFail();

    expect($feedback->is_anonymous)->toBeTrue()->and($feedback->user_id)->toBe($user->getKey())
        ->and(Filament::getPanel(panelWith(MyFeedbackResource::class))?->getPlugin('feedback'))->not->toBeNull();
});

it('registers the inbox and "My feedback" in a panel each', function (): void {
    expect(panelWith(FeedbackResource::class))
        ->not->toBeEmpty()
        ->and(panelWith(MyFeedbackResource::class))
        ->not->toBeEmpty();
});

it('will not resolve without a comment, and sends the comment to the submitter as the last reply', function (): void {
    $feedback = Feedback::factory()->repliable('guest@example.com')->create();
    $this->actingAs(staffMember('ViewAny:Feedback', 'View:Feedback', 'Respond:Feedback'));

    livewire(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
        ->callAction('resolve', ['comment' => ''])->assertHasActionErrors(['comment' => 'required']);

    expect($feedback->refresh()->status)->toBe(Status::Open);

    livewire(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
        ->callAction('resolve', ['comment' => 'All sorted, thank you.'])->assertHasNoActionErrors();

    expect($feedback->refresh()->status)->toBe(Status::Resolved)
        ->and($feedback->comments()->latest('id')->first())->body->toBe('All sorted, thank you.')->is_internal->toBeFalse();

    Notification::assertSentOnDemand(
        FeedbackReplied::class,
        fn (FeedbackReplied $notification): bool => $notification->resolved,
    );
});

it('keeps the resolution comment internal when the submitter opted out of replies', function (): void {
    $feedback = Feedback::factory()->create();
    $this->actingAs(staffMember('ViewAny:Feedback', 'View:Feedback', 'Respond:Feedback'));

    livewire(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
        ->callAction('resolve', ['comment' => 'Nothing more to do.'])->assertHasNoActionErrors();

    expect($feedback->refresh()->status)->toBe(Status::Resolved)
        ->and($feedback->comments()->firstOrFail()->is_internal)->toBeTrue();

    Notification::assertNotSentTo(new AnonymousNotifiable, FeedbackReplied::class);
});

it('reopens a resolved conversation and offers only open and resolved', function (): void {
    $feedback = Feedback::factory()->create([
        'status' => Status::Resolved,
        'closed_at' => now(),
    ]);
    $this->actingAs(staffMember('ViewAny:Feedback', 'View:Feedback', 'Respond:Feedback'));

    livewire(ViewFeedback::class, ['record' => $feedback->getRouteKey()])
        ->assertActionHidden('resolve')->callAction('reopen')->assertHasNoActionErrors();

    expect($feedback->refresh()->status)->toBe(Status::Open)->and($feedback->closed_at)->toBeNull()
        ->and(Status::cases())->toHaveCount(2);
});

it('emails the team about new feedback and new replies only when an address is configured', function (): void {
    config(['feedback.notify_email' => 'team@example.com, not-an-address']);
    $feedback = app(SubmitFeedback::class)->execute([
        'title' => 'Cold food',
        'message' => 'The food was cold.',
        'wants_replies' => true,
        'contact_email' => 'guest@example.com',
    ]);
    app(AddComment::class)->execute($feedback, 'Any update?');

    Notification::assertSentOnDemandTimes(TeamAlert::class, 2);
    Notification::assertSentOnDemand(
        TeamAlert::class,
        fn (mixed $n, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === ['team@example.com'],
    );

    $routeKey = $feedback->getRouteKey();
    $routeKey = is_scalar($routeKey) ? (string) $routeKey : '';

    Notification::assertSentOnDemand(TeamAlert::class, fn (TeamAlert $alert): bool => $alert->toMail(new AnonymousNotifiable)->actionUrl === FeedbackResource::getUrl('view', ['record' => $feedback], tenant: Tenant::resolve())
        && str($alert->toMail(new AnonymousNotifiable)->actionUrl)->contains($routeKey));

    Notification::fake();
    config(['feedback.notify_email' => null]);
    app(SubmitFeedback::class)->execute([
        'title' => 'Again',
        'message' => 'Another message here.',
    ]);

    Notification::assertNotSentTo(new AnonymousNotifiable, TeamAlert::class);
    Notification::assertSentOnDemandTimes(TeamAlert::class, 0);
});

it('opens a resolved conversation again when the submitter replies', function (): void {
    $feedback = Feedback::factory()->repliable()->create(['status' => Status::Resolved, 'closed_at' => now()]);

    app(AddComment::class)->execute($feedback, 'It happened again.');

    expect($feedback->refresh()->status)->toBe(Status::Open)->and($feedback->closed_at)->toBeNull();
});

it('keeps a resolved conversation resolved when staff add a note', function (): void {
    $feedback = Feedback::factory()->repliable()->create(['status' => Status::Resolved, 'closed_at' => now()]);

    app(AddComment::class)->execute($feedback, 'For the record.', staffMember(), internal: true);

    expect($feedback->refresh()->status)->toBe(Status::Resolved);
});

it('tells a named person about a reply in the system, and an anonymous one only by the address they left', function (): void {
    $person = User::factory()->createOne();
    $named = Feedback::factory()->for($person)->repliable()->create();
    $hidden = Feedback::factory()->for($person)->anonymous()->repliable('secret@example.com')->create();

    app(AddComment::class)->execute($hidden, 'Thank you.', staffMember());
    Notification::assertNotSentTo($person, FeedbackReplied::class);
    Notification::assertSentOnDemandTimes(FeedbackReplied::class, 1);

    app(AddComment::class)->execute($named, 'Thank you.', staffMember());
    Notification::assertSentTo($person, FeedbackReplied::class);
});

it('reports what went wrong and shows the person none of it', function (string $resource, string $page, string $action, array $data): void {
    Exceptions::fake();
    usePanel(panelWith($resource));
    $this->actingAs($user = staffMember('ViewAny:Feedback', 'View:Feedback', 'Respond:Feedback'));
    $feedback = Feedback::factory()->for($user)->repliable()->create();
    $fail = fn (): never => throw new LogicException('table feedback_entries is locked');
    Feedback::creating($fail);
    FeedbackComment::creating($fail);

    livewire($page, ['record' => $feedback->getRouteKey()])->callAction($action, $data);

    Exceptions::assertReported(LogicException::class);
    Toast::assertNotified(
        Toast::make()->title('Something went wrong')->body('Please try again, and contact support if the problem continues.')->danger()->persistent(),
    );
    expect($feedback->comments()->count())->toBe(0)->and($feedback->refresh()->status)->toBe(Status::Open);
})->with([
    'staff reply' => [FeedbackResource::class, ViewFeedback::class, 'reply', ['body' => 'Hello.']],
    'staff resolve' => [FeedbackResource::class, ViewFeedback::class, 'resolve', ['comment' => 'Done.']],
    'own reply' => [MyFeedbackResource::class, ViewMyFeedback::class, 'reply', ['body' => 'Hello.']],
    'new feedback' => [MyFeedbackResource::class, ListMyFeedback::class, GiveFeedback::class, ['title' => 'A title', 'message' => 'A message that is long enough.', 'is_anonymous' => 0]],
]);

it('opens "My feedback" in the browser, and each item only for the person who gave it', function (): void {
    $feedback = Feedback::factory()->for($owner = staffMember())->create(['title' => 'Cold food']);
    $address = MyFeedbackResource::getUrl('view', ['record' => $feedback], panel: 'home');

    $this->actingAs($owner)->get('/my-feedback')->assertOk()->assertSee('My feedback')->assertSee('Cold food');
    $this->get($address)->assertOk()->assertSee('Cold food');
    $this->actingAs(staffMember('ViewAny:Feedback', 'View:Feedback'))->get($address)->assertNotFound();
});

it('opens the inbox in the browser only for staff', function (): void {
    $this->get('/staff/feedback')->assertForbidden();
    $this->actingAs(staffMember('ViewAny:Feedback', 'View:Feedback'))->get('/staff/feedback')->assertOk()->assertSee('Feedback inbox');
});

it('alerts only the people who may answer', function (): void {
    $responder = staffMember('Respond:Feedback');
    $reader = staffMember('ViewAny:Feedback');

    app(SubmitFeedback::class)->execute(['title' => 'Cold food', 'message' => 'The food was cold.']);

    Notification::assertSentTo($responder, StaffAlert::class);
    Notification::assertNotSentTo($reader, StaffAlert::class);
});

it('says what a person did wrong in its own words', function (Throwable $refusal): void {
    Exceptions::fake();

    ErrorToast::error($refusal);

    Toast::assertNotified(Toast::make()->title('Something went wrong')->body('Not today.')->danger()->persistent());
    Exceptions::assertNothingReported();
})->with([
    'a rule' => fn (): Throwable => new RuntimeException('Not today.'),
    'no permission' => fn (): Throwable => new AuthorizationException('Not today.'),
]);

it('moves a conversation up when its status changes', function (): void {
    $this->travelTo('2026-01-01 08:00');
    $feedback = Feedback::factory()->repliable()->create();
    $feedback->touchActivity();

    $this->travelTo('2026-01-02 08:00');
    app(ChangeStatus::class)->resolve($feedback, 'Done.', staffMember());
    expect($feedback->refresh()->last_activity_at?->toDateString())->toBe('2026-01-02');

    $this->travelTo('2026-01-03 08:00');
    app(ChangeStatus::class)->reopen($feedback);
    expect($feedback->refresh()->last_activity_at?->toDateString())->toBe('2026-01-03');
});

it('narrows the inbox to what needs attention', function (): void {
    $this->actingAs(staffMember('ViewAny:Feedback'));
    $open = Feedback::factory()->create();
    $resolved = Feedback::factory()->create(['status' => Status::Resolved]);

    livewire(ListFeedback::class)
        ->filterTable('needs_attention')
        ->assertCanSeeTableRecords([$open])
        ->assertCanNotSeeTableRecords([$resolved]);
});
