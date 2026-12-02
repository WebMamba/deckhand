<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use AgUi\Run\ResumeEntry;
use AgUi\Run\ResumeStatus;

/** What a confirmation component's buttons answer: `approved: true` or `false`. */
final class Approval
{
    public static function given(ResumeEntry $resume): bool
    {
        // A refusal is still "resolved": "cancelled" is for a speaker who walked away.
        return ResumeStatus::Resolved === $resume->status && \is_array($resume->payload) && true === ($resume->payload['approved'] ?? false);
    }
}
