<?php

declare(strict_types=1);

namespace Gvvt\Volontariato;

/**
 * Pure business-logic service: converts raw API payloads into
 * enriched WorkHourRecord objects and groups them by status.
 */
final class WorkHourService
{
    /**
     * @param array<string, array<string, mixed>> $categories  Indexed by category-id string
     * @param list<array<string, mixed>>           $rawHours    Raw records from the API
     * @return array{pending: list<WorkHourRecord>, accepted: list<WorkHourRecord>, rejected: list<WorkHourRecord>}
     */
    public function groupByStatus(array $categories, array $rawHours): array
    {
        $pending  = [];
        $accepted = [];
        $rejected = [];

        foreach ($rawHours as $raw) {
            $record = $this->enrich($categories, $raw);

            match ($record->status) {
                WorkHourStatus::Pending  => $pending[]  = $record,
                WorkHourStatus::Accepted => $accepted[] = $record,
                WorkHourStatus::Rejected => $rejected[] = $record,
            };
        }

        return [
            'pending'  => $pending,
            'accepted' => $accepted,
            'rejected' => $rejected,
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $categories
     * @param array<string, mixed>                $raw
     */
    private function enrich(array $categories, array $raw): WorkHourRecord
    {
        $statusInt = (int) ($raw['status'] ?? 0);
        $status    = WorkHourStatus::from($statusInt);

        $duration = $this->parseDecimalDuration((string) ($raw['hours'] ?? '0:00'));
        $value    = $this->computeValue($categories, (string) ($raw['category'] ?? ''), $duration);

        $comment = (string) ($raw['comment'] ?? '');
        if ($status === WorkHourStatus::Pending) {
            $comment .= ' * Attività non ancora validata!';
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', (string) ($raw['jobdate'] ?? ''))
                    ?: new \DateTimeImmutable();

        $whid    = (int) ($raw['whid'] ?? 0);
        $jobText = (string) ($raw['jobtext'] ?? '');

        return new WorkHourRecord(
            whid:             $whid,
            date:             $date->format('d.m.y'),
            jobText:          $jobText,
            categoryInfo:     (string) ($raw['categoryinfo'] ?? ''),
            comment:          $comment,
            decimalDuration:  $duration,
            value:            $value,
            status:           $status,
        );
    }

    private function parseDecimalDuration(string $hoursMinutes): float
    {
        [$h, $m] = explode(':', $hoursMinutes, 2) + [0, '0'];

        return (float) $h + ((float) $m / 60.0);
    }

    /**
     * @param array<string, array<string, mixed>> $categories
     */
    private function computeValue(array $categories, string $categoryId, float $duration): float
    {
        if (!isset($categories[$categoryId])) {
            return 0.0;
        }
        $cost = (float) ($categories[$categoryId]['valueabove'] ?? 0);

        return $cost * $duration;
    }
}
