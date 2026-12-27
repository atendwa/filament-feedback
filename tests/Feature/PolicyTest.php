<?php

declare(strict_types=1);

use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Policies\FeedbackPolicy;

it('asks for the permission of the same name', function (string $method, string $permission): void {
    $feedback = Feedback::factory()->createOne();
    $policy = new FeedbackPolicy;

    expect($policy->{$method}(staffMember(), $feedback))->toBeFalse()
        ->and($policy->{$method}(staffMember("{$permission}:Feedback"), $feedback))->toBeTrue();
})->with([
    'view' => ['view', 'View'],
    'view any' => ['viewAny', 'ViewAny'],
    'respond' => ['respond', 'Respond'],
    'delete' => ['delete', 'Delete'],
    'delete any' => ['deleteAny', 'DeleteAny'],
    'restore any' => ['restoreAny', 'RestoreAny'],
    'force delete any' => ['forceDeleteAny', 'ForceDeleteAny'],
]);

it('restores and erases only what was deleted, and deletes only what was not', function (): void {
    $user = staffMember('Delete:Feedback', 'Restore:Feedback', 'ForceDelete:Feedback');
    $deleted = Feedback::factory()->createOne()->forceFill(['deleted_at' => now()]);
    $kept = Feedback::factory()->createOne();
    $policy = new FeedbackPolicy;

    expect($policy->restore($user, $deleted))->toBeTrue()
        ->and($policy->forceDelete($user, $deleted))->toBeTrue()
        ->and($policy->delete($user, $deleted))->toBeFalse()
        ->and($policy->restore($user, $kept))->toBeFalse()
        ->and($policy->forceDelete($user, $kept))->toBeFalse()
        ->and($policy->restore(staffMember(), $deleted))->toBeFalse()
        ->and($policy->forceDelete(staffMember(), $deleted))->toBeFalse();
});

it('lets nobody write or change feedback as staff', function (): void {
    $user = staffMember('Create:Feedback', 'Update:Feedback');

    expect($user->can('create', Feedback::class))->toBeFalse()
        ->and($user->can('update', Feedback::factory()->createOne()))->toBeFalse();
});
