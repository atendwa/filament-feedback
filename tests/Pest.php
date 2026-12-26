<?php

declare(strict_types=1);

use Atendwa\Feedback\Tests\Fixtures\User;
use Atendwa\Feedback\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Panel;
use Spatie\Permission\Models\Permission;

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

function staffMember(string ...$permissions): User
{
    $user = User::factory()->create();
    collect($permissions)->each(
        fn (string $name) => $user->givePermissionTo(Permission::findOrCreate($name))
    );

    return $user;
}
