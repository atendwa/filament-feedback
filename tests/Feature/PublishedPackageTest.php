<?php

declare(strict_types=1);

use Atendwa\Feedback\Enums\Status;
use Atendwa\Feedback\Filament\FeedbackPlugin;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Notifications\FeedbackReceived;
use Atendwa\Feedback\Notifications\FeedbackReplied;
use Atendwa\Feedback\Notifications\StaffAlert;
use Atendwa\Feedback\Policies\FeedbackPolicy;
use Atendwa\Feedback\Support\Toast;
use Atendwa\Feedback\Tests\Fixtures\User;
use Filament\Notifications\Notification;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

it('ships the stylesheet its views need', function (): void {
    $styles = collect(FilamentAsset::getStyles(['atendwa/filament-feedback']));

    expect($styles)->toHaveCount(1)
        ->and(File::get((string) $styles->sole()->getPath()))
        ->toContain('.max-w-2xl')
        ->toContain('.whitespace-pre-line')
        ->not->toContain('@layer utilities{');
});

it('styles the public page with the panel theme until the application sets its own', function (): void {
    $this->get(route('feedback.create'))->assertOk()->assertSee('filament/filament/app.css')->assertSee('--font-family');
});

it('has a translation for every key the package uses', function (): void {
    $files = [...File::allFiles(__DIR__ . '/../../src'), ...File::allFiles(__DIR__ . '/../../resources/views')];
    $keys = collect($files)->flatMap(function (SplFileInfo $file): array {
        preg_match_all("/'(feedback::feedback\.[a-z_.]*[a-z_])'/", File::get($file->getPathname()), $matches);

        return $matches[1];
    })->unique();

    expect($keys->count())->toBeGreaterThan(80)
        ->and($keys->reject(fn (string $key): bool => is_string(trans($key)))->values()->all())->toBe([]);
});

it('uses translated text the application publishes', function (): void {
    app('translator')->addLines(['feedback.form.heading' => 'Dinos qué piensas', 'feedback.status.open' => 'Abierto'], 'es', 'feedback');
    app()->setLocale('es');

    $this->get(route('feedback.create'))->assertOk()->assertSee('Dinos qué piensas')->assertSee('Stay anonymous');
    expect(Status::Open->getLabel())->toBe('Abierto');
});

it('uses the configured reference prefix', function (): void {
    $feedback = Feedback::factory()->create();

    expect($feedback->reference())->toBe('FB-00001');

    config(['feedback.reference_prefix' => 'HELP-']);

    expect($feedback->reference())->toBe('HELP-00001');
});

it('has no public form when the application turns it off, but keeps conversations', function (): void {
    config(['feedback.public.enabled' => false]);
    Route::setRoutes(new RouteCollection);

    require __DIR__ . '/../../routes/web.php';

    Route::getRoutes()->refreshNameLookups();

    expect(Route::has('feedback.create'))->toBeFalse()->and(Route::has('feedback.thread'))->toBeTrue();
});

it('writes the acknowledgement and reply messages', function (): void {
    $feedback = Feedback::factory()->anonymous()->repliable('guest@example.com')->create(['title' => 'Slow queue']);
    $comment = $feedback->comments()->create(['body' => 'We added a till.', 'is_internal' => false, 'is_from_submitter' => false]);

    $received = (new FeedbackReceived($feedback))->toMail(new stdClass);
    $replied = (new FeedbackReplied($feedback, $comment))->toMail(new stdClass);
    $resolved = (new FeedbackReplied($feedback, $comment, resolved: true));

    expect($received->subject)->toBe('We received your feedback (FB-00001)')
        ->and($received->outroLines)->toBe(['Our staff only see the nickname "' . $feedback->alias . '", never your name.'])
        ->and($received->actionUrl)->toBe($feedback->threadUrl())
        ->and($replied->subject)->toBe('A reply to your feedback (FB-00001)')
        ->and($replied->greeting)->toBe('We have replied to "Slow queue"')
        ->and($replied->introLines)->toBe(['We added a till.'])
        ->and($resolved->toMail(new stdClass)->subject)->toBe('Your feedback was resolved (FB-00001)')
        ->and($resolved->toDatabase(new stdClass)['title'])->toBe('Resolved: your feedback FB-00001')
        ->and($resolved->via(new User))->toBe(['mail', 'database'])
        ->and($resolved->via(new stdClass))->toBe(['mail'])
        ->and((new StaffAlert($feedback, 'New'))->toDatabase(new stdClass)['title'])->toBe('New');
});

it('works with plain gates instead of a permission package', function (): void {
    Gate::define('ViewAny:Feedback', fn (User $user): bool => $user->getAttribute('name') === 'Agent');
    Gate::define('Respond:Feedback', fn (User $user): bool => $user->getAttribute('name') === 'Agent');
    $agent = User::factory()->create(['name' => 'Agent']);
    $other = User::factory()->create(['name' => 'Other']);

    expect($agent->can('viewAny', Feedback::class))->toBeTrue()
        ->and($agent->can('respond', Feedback::class))->toBeTrue()
        ->and($other->can('viewAny', Feedback::class))->toBeFalse()
        ->and($other->can('respond', Feedback::class))->toBeFalse();
});

it('lets people open only their own named feedback, and only trash holders restore', function (): void {
    $owner = User::factory()->create();
    $named = Feedback::factory()->create(['user_id' => $owner->getKey()]);
    $anonymous = Feedback::factory()->anonymous()->create(['user_id' => $owner->getKey()]);
    $policy = new FeedbackPolicy;

    expect($policy->view($owner, $named))->toBeTrue()
        ->and($policy->view($owner, $anonymous))->toBeFalse()
        ->and($policy->view(User::factory()->create(), $named))->toBeFalse()
        ->and($policy->create())->toBeFalse()
        ->and($policy->update())->toBeFalse();

    Gate::before(fn (): bool => true);

    expect($policy->delete($owner, $named))->toBeTrue()->and($policy->restore($owner, $named))->toBeFalse();

    $named->delete();

    expect($policy->delete($owner, $named))->toBeFalse()
        ->and($policy->restore($owner, $named))->toBeTrue()
        ->and($policy->forceDelete($owner, $named))->toBeTrue();
});

it('shows readable failures and hides internal ones', function (): void {
    Toast::error(new RuntimeException('This conversation is not open for replies.'));
    Notification::assertNotified('Something went wrong');
});

it('places the inbox through the plugin', function (): void {
    FeedbackPlugin::make()->navigationGroup('Support')->sort(3);

    expect(config('feedback.navigation.group'))->toBe('Support')->and(config('feedback.navigation.sort'))->toBe(3);
});
