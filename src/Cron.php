<?php

declare(strict_types=1);

namespace PbootScheduler;

use DateTimeImmutable;
use DateTimeZone;

/**
 * **解析后的 cron** ✓（H01~H05 ✓）。
 */
final class Cron
{
    /** @var array<int, int> */
    private array $minutes;
    /** @var array<int, int> */
    private array $hours;
    /** @var array<int, int> */
    private array $days;
    /** @var array<int, int> */
    private array $months;
    /** @var array<int, int> */
    private array $weekdays;

    /**
     * @param array<int, int> $minutes 分 ✓
     * @param array<int, int> $hours 时 ✓
     * @param array<int, int> $days 日 ✓
     * @param array<int, int> $months 月 ✓
     * @param array<int, int> $weekdays 周 ✓
     */
    private function __construct(array $minutes, array $hours, array $days, array $months, array $weekdays)
    {
        $this->minutes = $minutes;
        $this->hours = $hours;
        $this->days = $days;
        $this->months = $months;
        $this->weekdays = $weekdays;
    }

    /**
     * 解析 **cron 表达式** ✓（H01~H03 ✓）。
     *
     * @return array{0: Cron|null, 1: string} cron 与结果码 ✓
     */
    public static function parse(string $expression): array
    {
        $trimmed = trim($expression);
        if ($trimmed === '') {
            return [null, Code::INVALID_CRON];
        }
        $segments = preg_split('/\s+/', $trimmed) ?: [];
        if (count($segments) !== 5) {
            return [null, Code::INVALID_CRON];
        }
        $minutes = Rules::parseField($segments[0], 0, 59);
        $hours = Rules::parseField($segments[1], 0, 23);
        $days = Rules::parseField($segments[2], 1, 31);
        $months = Rules::parseField($segments[3], 1, 12);
        $weekdays = Rules::parseField($segments[4], 0, 7);
        if ($minutes === null || $hours === null || $days === null || $months === null || $weekdays === null) {
            return [null, Code::INVALID_CRON];
        }

        return [
            new Cron($minutes, $hours, $days, $months, Rules::normalizeWeekdays($weekdays)),
            Code::OK,
        ];
    }

    /**
     * 解析 **cron 的单个字段** ✓（H03 ✓）。
     *
     * @return array{0: array<int, int>|null, 1: string} 取值集合与结果码 ✓
     */
    public static function parseFieldValue(string $field, string $expr): array
    {
        $name = strtolower(trim($field));
        if ($name === 'minute') {
            $min = 0;
            $max = 59;
        } elseif ($name === 'hour') {
            $min = 0;
            $max = 23;
        } elseif ($name === 'day') {
            $min = 1;
            $max = 31;
        } elseif ($name === 'month') {
            $min = 1;
            $max = 12;
        } elseif ($name === 'weekday') {
            $min = 0;
            $max = 7;
        } else {
            return [null, Code::INVALID_CRON];
        }
        $values = Rules::parseField($expr, $min, $max);
        if ($values === null) {
            return [null, Code::INVALID_CRON];
        }
        if ($min === 0 && $max === 7) {
            $values = Rules::normalizeWeekdays($values);
        }

        return [$values, Code::OK];
    }

    /** 判 **某时刻是否命中** ✓（H05 ✓ —— 秒部分**忽略** ✓）。 */
    public function matches(int $epochSecond): bool
    {
        $moment = self::toUtc($epochSecond);

        return in_array((int) $moment->format('i'), $this->minutes, true)
            && in_array((int) $moment->format('G'), $this->hours, true)
            && in_array((int) $moment->format('j'), $this->days, true)
            && in_array((int) $moment->format('n'), $this->months, true)
            && in_array((int) $moment->format('w'), $this->weekdays, true);
    }

    /** 取 **下一次触发时刻** ✓（H04 ✓ —— 四年内无解返回 0 ✓）。 */
    public function next(int $nowEpochSecond): int
    {
        $moment = self::toUtc($nowEpochSecond)->setTime(
            (int) self::toUtc($nowEpochSecond)->format('G'),
            (int) self::toUtc($nowEpochSecond)->format('i'),
            0
        );
        $moment = $moment->modify('+1 minute');
        $limit = $moment->modify('+' . Constants::MAX_CRON_YEARS . ' years');
        while ($moment < $limit) {
            if (!in_array((int) $moment->format('n'), $this->months, true)) {
                $moment = $moment->setDate((int) $moment->format('Y'), (int) $moment->format('n') + 1, 1)->setTime(0, 0, 0);
                continue;
            }
            if (!in_array((int) $moment->format('j'), $this->days, true)) {
                $moment = $moment->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }
            if (!in_array((int) $moment->format('w'), $this->weekdays, true)) {
                $moment = $moment->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }
            if (!in_array((int) $moment->format('G'), $this->hours, true)) {
                // 注 ✓：**必须用新对象的小时数** ✓ —— 否则 `setTime` 会把时刻改回原值 ✓（死循环 ✓）
                $advanced = $moment->modify('+1 hour');
                $moment = $advanced->setTime((int) $advanced->format('G'), 0, 0);
                continue;
            }
            if (!in_array((int) $moment->format('i'), $this->minutes, true)) {
                $moment = $moment->modify('+1 minute');
                continue;
            }

            return $moment->getTimestamp();
        }

        return 0;
    }

    /** 把 **Unix 秒**转成 UTC 时刻 ✓。 */
    private static function toUtc(int $epochSecond): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . $epochSecond))->setTimezone(new DateTimeZone('UTC'));
    }
}
