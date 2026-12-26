<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Filament\Concerns;

use Atendwa\Feedback\Filament\FeedbackPlugin;
use BackedEnum;
use Closure;
use Filament\Clusters\Cluster;
use Filament\Panel;
use Filament\Resources\ResourceConfiguration;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

trait HasFeedbackNavigation
{
    /**
     * @return class-string<Cluster>|null
     */
    public static function getCluster(): ?string
    {
        $cluster = self::placement('cluster');

        return is_string($cluster) && is_subclass_of($cluster, Cluster::class) ? $cluster : null;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $group = self::placement('group');

        return is_string($group) || $group instanceof UnitEnum ? $group : null;
    }

    public static function getNavigationParentItem(): ?string
    {
        $item = self::placement('parent_item');

        return is_string($item) ? $item : null;
    }

    public static function getNavigationSort(): ?int
    {
        $sort = self::placement('sort');

        return is_int($sort) ? $sort : null;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) (self::placement('visible') ?? true);
    }

    public static function getNavigationLabel(): string
    {
        $label = self::placement('label');

        return is_string($label) ? $label : self::defaultNavigationLabel();
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        $icon = self::placement('icon');

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : parent::getNavigationIcon();
    }

    public static function getActiveNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        $icon = self::placement('active_icon') ?? self::placement('icon');

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : parent::getActiveNavigationIcon();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        $slug = $panel instanceof Panel
            ? FeedbackPlugin::whileOn($panel, fn (): mixed => self::placement('slug'))
            : self::placement('slug');

        return is_string($slug) ? $slug : parent::getSlug($panel);
    }

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return $panel instanceof Panel
            ? FeedbackPlugin::whileOn($panel, fn (): string => parent::getRouteBaseName($panel))
            : parent::getRouteBaseName();
    }

    public static function registerRoutes(
        Panel $panel,
        ?Closure $registerPageRoutes = null,
        ?ResourceConfiguration $configuration = null,
    ): void {
        FeedbackPlugin::whileOn($panel, function () use ($panel, $registerPageRoutes, $configuration): void {
            parent::registerRoutes($panel, $registerPageRoutes, $configuration);
        });
    }

    abstract protected static function defaultNavigationLabel(): string;

    abstract protected static function configPrefix(): string;

    private static function placement(string $key): mixed
    {
        return FeedbackPlugin::current()?->placement(self::class, $key)
            ?? config('feedback.navigation.' . self::configPrefix() . $key);
    }
}
