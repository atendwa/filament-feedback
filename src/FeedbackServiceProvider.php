<?php

declare(strict_types=1);

namespace Atendwa\Feedback;

use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Policies\FeedbackPolicy;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class FeedbackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/feedback.php', 'feedback');
    }

    /**
     * @throws RuntimeException
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'feedback');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'feedback');

        Blade::anonymousComponentPath(__DIR__ . '/../resources/views', 'feedback');

        Gate::policy(Feedback::class, FeedbackPolicy::class);

        FilamentAsset::register([
            Css::make('feedback-styles', __DIR__ . '/../resources/dist/feedback.css'),
        ], package: 'atendwa/filament-feedback');

        $this->publishes([__DIR__ . '/../config/feedback.php' => config_path('feedback.php')], 'feedback-config');
        $this->publishes([__DIR__ . '/../resources/lang' => lang_path('vendor/feedback')], 'feedback-translations');
        $this->publishes([__DIR__ . '/../resources/views' => resource_path('views/vendor/feedback')], 'feedback-views');
    }
}
