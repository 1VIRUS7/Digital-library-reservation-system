<?php
/**
 * LoanPolicy - THE function that makes the difference in this project:
 * calculating the delay. All date and fine rules are here, in one place,
 * so the "My loans" page, the librarian panel and the reports always
 * give the same answer.
 *
 *   days late = (return date, or today if not returned yet) - due date
 *   fine      = days late x FINE_PER_DAY
 *   colour    = on time (green) / close (yellow) / late (red)
 */
class LoanPolicy
{
    public const ON_TIME = 'on_time';
    public const CLOSE   = 'close';
    public const LATE    = 'late';

    public static function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today');
    }

    private static function day(string $date): DateTimeImmutable
    {
        return (new DateTimeImmutable($date))->setTime(0, 0);
    }

    /** Signed difference in whole days: $to - $from. */
    public static function daysBetween(string $from, string $to): int
    {
        $diff = self::day($from)->diff(self::day($to));
        return $diff->invert ? -$diff->days : $diff->days;
    }

    /** Days left until the due date (negative when late). */
    public static function daysLeft(string $dueDate): int
    {
        return self::daysBetween(self::today()->format('Y-m-d'), $dueDate);
    }

    /** Days late: counted to the return date, or to today if still out. Never negative. */
    public static function daysLate(string $dueDate, ?string $returnedAt = null): int
    {
        $end = $returnedAt ?: self::today()->format('Y-m-d');
        return max(0, self::daysBetween($dueDate, $end));
    }

    public static function fineFor(int $daysLate): float
    {
        return round(max(0, $daysLate) * FINE_PER_DAY, 2);
    }

    /** on_time / close / late for an active loan. */
    public static function dueState(string $dueDate): string
    {
        $left = self::daysLeft($dueDate);
        if ($left < 0) {
            return self::LATE;
        }
        if ($left <= DUE_SOON_DAYS) {
            return self::CLOSE;
        }
        return self::ON_TIME;
    }

    /** Label, Bootstrap colour and a sentence for the state, ready for the page. */
    public static function describe(string $dueDate): array
    {
        $left  = self::daysLeft($dueDate);
        $state = self::dueState($dueDate);
        if ($state === self::LATE) {
            $late = -$left;
            return [
                'state' => $state, 'label' => 'Late', 'color' => 'danger',
                'text'  => $late . ' day' . ($late === 1 ? '' : 's') . ' late',
                'days_late' => $late, 'fine' => self::fineFor($late),
            ];
        }
        if ($state === self::CLOSE) {
            $text = $left === 0 ? 'Due today' : $left . ' day' . ($left === 1 ? '' : 's') . ' left';
            return ['state' => $state, 'label' => 'Close', 'color' => 'warning', 'text' => $text, 'days_late' => 0, 'fine' => 0.0];
        }
        return ['state' => $state, 'label' => 'On time', 'color' => 'success', 'text' => $left . ' days left', 'days_late' => 0, 'fine' => 0.0];
    }

    /** The return date for a loan of $days days starting today (or from $from). */
    public static function dueDateFor(int $days, ?string $from = null): string
    {
        $start = $from ? self::day($from) : self::today();
        return $start->modify('+' . $days . ' days')->format('Y-m-d');
    }

    public static function pickupDeadline(): string
    {
        return self::dueDateFor(PICKUP_DAYS);
    }

    public static function isValidPeriod(int $days): bool
    {
        return in_array($days, LOAN_PERIODS, true);
    }
}
