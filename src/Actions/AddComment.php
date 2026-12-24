<?php

declare(strict_types=1);

namespace Atendwa\Feedback\Actions;

use Atendwa\Feedback\Enums\Status;
use Atendwa\Feedback\Models\Feedback;
use Atendwa\Feedback\Models\FeedbackComment;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use RuntimeException;

final class AddComment
{
    /**
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function execute(
        Feedback $feedback,
        string $body,
        ?Model $staff = null,
        bool $internal = false,
        bool $resolving = false,
    ): FeedbackComment {
        $fromSubmitter = ! $staff instanceof Model;

        $this->ensureAllowed($feedback, $fromSubmitter, $internal);

        $comment = $feedback->comments()->create([
            'user_id' => $staff?->getKey(),
            'is_from_submitter' => $fromSubmitter,
            'is_internal' => $internal,
            'body' => $body,
        ]);

        $this->reopenIfFinished($feedback, $fromSubmitter);
        $feedback->touchActivity();

        (new AnnounceComment)->execute(
            $feedback,
            $comment,
            $fromSubmitter,
            $internal,
            $resolving,
        );

        return $comment;
    }

    /**
     * @throws RuntimeException
     */
    private function ensureAllowed(Feedback $feedback, bool $fromSubmitter, bool $internal): void
    {
        throw_if(
            $fromSubmitter && ! $feedback->canBeRepliedTo(),
            __('feedback::feedback.errors.closed'),
        );
        throw_if(
            ! $fromSubmitter && ! $internal && ! $feedback->wants_replies,
            __('feedback::feedback.errors.opted_out'),
        );
    }

    private function reopenIfFinished(Feedback $feedback, bool $fromSubmitter): void
    {
        if ($fromSubmitter && $feedback->status->isFinished()) {
            $feedback->update(['status' => Status::Open, 'closed_at' => null]);
        }
    }
}
