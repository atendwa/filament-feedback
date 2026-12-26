<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Filament;

use Atendwa\Feedback\Filament\Resources\FeedbackResource;
use Atendwa\Feedback\Filament\Resources\MyFeedbackResource;
use BackedEnum;
use Closure;
use Filament\Clusters\Cluster;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Resources\Resource as FilamentResource;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use UnitEnum;

final class FeedbackPlugin implements Plugin
{
    private const string ID = 'feedback';

    private static ?self $active = null;

    private bool $inbox = true;

    private bool $mine = true;

    private bool $loginLink = false;

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $placements = [];

    public static function make(): self
    {
        return new self;
    }

    public static function current(): ?self
    {
        return self::$active ?? self::on(Filament::getCurrentOrDefaultPanel());
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     */
    public static function whileOn(?Panel $panel, Closure $callback): mixed
    {
        return self::activate(self::on($panel), $callback);
    }

    public static function inboxPanel(): ?Panel
    {
        return collect([Filament::getCurrentOrDefaultPanel(), ...Filament::getPanels()])
            ->first(fn (?Panel $panel): bool => in_array(FeedbackResource::class, $panel?->getResources() ?? [], strict: true));
    }

    public function inboxOnly(): self
    {
        $this->mine = false;

        return $this;
    }

    public function mineOnly(): self
    {
        $this->inbox = false;

        return $this;
    }

    public function loginLink(): self
    {
        $this->loginLink = true;

        return $this;
    }

    /**
     * @param  class-string<Cluster>  $cluster
     * @param  class-string<FilamentResource>|null  $for
     */
    public function cluster(string $cluster, ?string $for = null): self
    {
        return $this->place('cluster', $cluster, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function navigationGroup(string|UnitEnum|Closure $group, ?string $for = null): self
    {
        return $this->place('group', $group, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function navigationParentItem(string|Closure $item, ?string $for = null): self
    {
        return $this->place('parent_item', $item, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function navigationSort(int|Closure $sort, ?string $for = null): self
    {
        return $this->place('sort', $sort, $for);
    }

    public function sort(int $sort): self
    {
        return $this->navigationSort($sort);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function navigationLabel(string|Closure $label, ?string $for = null): self
    {
        return $this->place('label', $label, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function navigationIcon(string|BackedEnum|Closure $icon, ?string $for = null): self
    {
        return $this->place('icon', $icon, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function activeNavigationIcon(string|BackedEnum|Closure $icon, ?string $for = null): self
    {
        return $this->place('active_icon', $icon, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function registerNavigation(bool|Closure $condition = true, ?string $for = null): self
    {
        return $this->place('visible', $condition, $for);
    }

    /**
     * @param  class-string<FilamentResource>|null  $for
     */
    public function slug(string $slug, ?string $for = null): self
    {
        return $this->place('slug', $slug, $for);
    }

    public function placement(string $resource, string $key): mixed
    {
        $shared = $resource === $this->mainResource() ? $this->placements[''][$key] ?? null : null;

        return value($this->placements[$resource][$key] ?? $shared);
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        if ($this->loginLink && config('feedback.public.enabled', true)) {
            $panel->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): View => view('feedback::partials.login-link'),
            );
        }

        self::activate($this, fn (): Panel => $panel->resources(array_filter([
            $this->inbox ? FeedbackResource::class : null,
            $this->mine ? MyFeedbackResource::class : null,
        ])));
    }

    public function boot(Panel $panel): void {}

    private static function on(?Panel $panel): ?self
    {
        $plugin = $panel?->hasPlugin(self::ID) ? $panel->getPlugin(self::ID) : null;

        return $plugin instanceof self ? $plugin : null;
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     */
    private static function activate(?self $plugin, Closure $callback): mixed
    {
        $previous = self::$active;
        self::$active = $plugin;

        try {
            return $callback();
        } finally {
            self::$active = $previous;
        }
    }

    private function mainResource(): string
    {
        return $this->inbox ? FeedbackResource::class : MyFeedbackResource::class;
    }

    private function place(string $key, mixed $value, ?string $for): self
    {
        $this->placements[$for ?? ''][$key] = $value;

        return $this;
    }
}
