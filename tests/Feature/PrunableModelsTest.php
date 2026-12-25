<?php

declare(strict_types=1);

use Atendwa\Feedback\Models\Feedback;
use Illuminate\Database\Eloquent\Prunable;

it('makes every model prunable', function (): void {
    $models = collect(glob(__DIR__ . '/../../src/Models/*.php') ?: [])->map(fn (string $file): string => 'Atendwa\\Feedback\\Models\\' . basename($file, '.php'));

    expect($models->reject(fn (string $model): bool => in_array(Prunable::class, class_uses_recursive($model), strict: true))->all())->toBe([]);
});

it('keeps every record until a model defines what is stale', function (): void {
    $feedback = Feedback::factory()->create();

    $this->artisan('model:prune', ['--model' => [Feedback::class]])->assertSuccessful();

    expect($feedback->fresh())->not->toBeNull();
});
