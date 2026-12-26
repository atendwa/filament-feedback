<?php

declare(strict_types=1);

use Atendwa\Feedback\Filament\FeedbackPlugin;
use Atendwa\Feedback\Filament\Resources\FeedbackResource;
use Atendwa\Feedback\Filament\Resources\MyFeedbackResource;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Notifications\TeamAlert;
use Atendwa\Feedback\Tests\Fixtures\HelpCluster;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Notifications\AnonymousNotifiable;
use function Pest\Laravel\get;

function useFeedbackPlugin(FeedbackPlugin $plugin): void
{
    Filament::setCurrentPanel(Panel::make()->id('demo')->plugin($plugin));
}

it('has a place without any setting', function (): void {
    config()->set('feedback.navigation', []);

    expect(FeedbackResource::getActiveNavigationIcon())->toBe('heroicon-s-inbox-stack')
        ->and(FeedbackResource::getNavigationIcon())->toBe('heroicon-o-inbox-stack')
        ->and(MyFeedbackResource::getNavigationLabel())->toBe('My feedback')
        ->and(FeedbackResource::getNavigationParentItem())->toBeNull()
        ->and(FeedbackResource::shouldRegisterNavigation())->toBeTrue()
        ->and(MyFeedbackResource::getSlug())->toBe('my-feedback')
        ->and(FeedbackResource::getNavigationGroup())->toBeNull()
        ->and(FeedbackResource::getNavigationSort())->toBeNull()
        ->and(FeedbackResource::getCluster())->toBeNull();
});

it('takes the place of each page from the config', function (): void {
    config()->set('feedback.navigation', [
        'mine_cluster' => HelpCluster::class,
        'mine_label' => 'My questions',
        'icon' => 'heroicon-o-star',
        'group' => 'Support',
        'visible' => false,
        'mine_sort' => 7,
        'sort' => 3,
    ]);

    expect(MyFeedbackResource::getNavigationLabel())->toBe('My questions')
        ->and(FeedbackResource::getActiveNavigationIcon())->toBe('heroicon-o-star')
        ->and(MyFeedbackResource::getCluster())->toBe(HelpCluster::class)
        ->and(FeedbackResource::getNavigationIcon())->toBe('heroicon-o-star')
        ->and(MyFeedbackResource::shouldRegisterNavigation())->toBeTrue()
        ->and(FeedbackResource::shouldRegisterNavigation())->toBeFalse()
        ->and(FeedbackResource::getNavigationGroup())->toBe('Support')
        ->and(MyFeedbackResource::getNavigationGroup())->toBeNull()
        ->and(MyFeedbackResource::getNavigationSort())->toBe(7)
        ->and(FeedbackResource::getNavigationSort())->toBe(3)
        ->and(FeedbackResource::getCluster())->toBeNull();
});

it('places the inbox through the plugin, before the config', function (): void {
    config()->set('feedback.navigation.group', 'Config');

    useFeedbackPlugin(FeedbackPlugin::make()
        ->activeNavigationIcon('heroicon-s-star')
        ->navigationParentItem('Settings')
        ->navigationIcon('heroicon-o-star')
        ->navigationLabel(fn (): string => 'Questions')
        ->cluster(HelpCluster::class)
        ->navigationGroup('Support')
        ->registerNavigation(condition: false)
        ->slug('questions')
        ->sort(3));

    expect(FeedbackResource::getActiveNavigationIcon())->toBe('heroicon-s-star')
        ->and(FeedbackResource::getNavigationIcon())->toBe('heroicon-o-star')
        ->and(FeedbackResource::getNavigationParentItem())->toBe('Settings')
        ->and(FeedbackResource::shouldRegisterNavigation())->toBeFalse()
        ->and(FeedbackResource::getNavigationLabel())->toBe('Questions')
        ->and(FeedbackResource::getNavigationGroup())->toBe('Support')
        ->and(FeedbackResource::getCluster())->toBe(HelpCluster::class)
        ->and(FeedbackResource::getSlug())->toBe('questions')
        ->and(FeedbackResource::getNavigationSort())->toBe(3)
        ->and(MyFeedbackResource::getNavigationLabel())->toBe('My feedback')
        ->and(MyFeedbackResource::getSlug())->toBe('my-feedback')
        ->and(MyFeedbackResource::getCluster())->toBeNull()
        ->and(config('feedback.navigation.group'))->toBe('Config');
});

it('places "My feedback" when it is named, or alone', function (FeedbackPlugin $plugin): void {
    useFeedbackPlugin($plugin);

    expect(MyFeedbackResource::getNavigationGroup())->toBe('Account')
        ->and(FeedbackResource::getNavigationGroup())->toBeNull();
})->with([
    'named' => fn (): FeedbackPlugin => FeedbackPlugin::make()->navigationGroup('Account', for: MyFeedbackResource::class),
    'alone' => fn (): FeedbackPlugin => FeedbackPlugin::make()->mineOnly()->navigationGroup('Account'),
]);

it('keeps the pages and addresses of two panels apart', function (): void {
    foreach (['staff', 'help-desk'] as $current) {
        Filament::setCurrentPanel($current);

        expect(FeedbackResource::getUrl(panel: 'help-desk'))->toEndWith('/help-desk/help/questions')
            ->and(FeedbackResource::getUrl(panel: 'staff'))->toEndWith('/staff/feedback');
    }

    $this->actingAs(staffMember('ViewAny:Feedback'));

    get('/help-desk/help/questions')->assertOk()->assertSee('Questions');
    get('/help-desk/feedback')->assertNotFound();
    get('/staff/feedback')->assertOk();
});

it('links the team alert to a panel that has the inbox', function (): void {
    $alert = new TeamAlert(Feedback::factory()->create(), 'New feedback');

    Filament::setCurrentPanel('home');
    expect($alert->toMail(new AnonymousNotifiable)->actionUrl)->toContain('/staff/feedback/');

    Filament::setCurrentPanel('help-desk');
    expect($alert->toMail(new AnonymousNotifiable)->actionUrl)->toContain('/help-desk/help/questions/');
});
