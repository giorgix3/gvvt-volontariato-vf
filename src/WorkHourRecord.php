<?php

declare(strict_types=1);

namespace Gvvt\Volontariato;

/**
 * Represents a single work-hour record after enrichment.
 */
final readonly class WorkHourRecord
{
    public function __construct(
        public readonly int    $whid,
        public readonly string $date,
        public readonly string $jobText,
        public readonly string $categoryInfo,
        public readonly string $comment,
        public readonly float  $decimalDuration,
        public readonly float  $value,
        public readonly WorkHourStatus $status,
    ) {}
}
