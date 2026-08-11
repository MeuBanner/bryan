<?php

declare(strict_types=1);

namespace App\Support;

final class ReportPeriod
{
    /** @return array{0: string, 1: string, 2: string} [from, to, preset] */
    public static function resolve(?string $preset, ?string $from, ?string $to): array
    {
        $preset = $preset ?: 'month';

        return match ($preset) {
            'today' => [date('Y-m-d'), date('Y-m-d'), 'today'],
            'last7' => [date('Y-m-d', strtotime('-6 days')), date('Y-m-d'), 'last7'],
            'month' => [date('Y-m-01'), date('Y-m-t'), 'month'],
            'last_month' => [
                date('Y-m-01', strtotime('first day of last month')),
                date('Y-m-t', strtotime('last day of last month')),
                'last_month',
            ],
            'custom' => [$from ?: date('Y-m-01'), $to ?: date('Y-m-d'), 'custom'],
            default => [date('Y-m-01'), date('Y-m-t'), 'month'],
        };
    }
}
