<?php

declare(strict_types=1);

use Atendwa\Feedback\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Panel;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/**
 * @throws RuntimeException
 */
function panelWith(string $resource): string
{
    return collect(Filament::getPanels())
        ->first(fn (Panel $panel): bool => in_array($resource, $panel->getResources(), strict: true))
        ?->getId() ?? throw new RuntimeException($resource . ' is not in any panel.');
}

/**
 * @throws RuntimeException
 */
function usePanel(string $id): void
{
    Filament::setCurrentPanel(Filament::getPanel($id));
}
