<?php

namespace App\Services\Drafting;

use RuntimeException;

final class DrafterUnavailableException extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self("The workflow drafter is not available: {$reason}");
    }
}
