<?php

declare(strict_types=1);

namespace PbootScheduler;

/**
 * **纯规则函数** ✓ —— 五语言必须逐字一致 ✓。
 */
final class Rules
{
    private function __construct()
    {
    }

    /** 归一 **misfire 策略** ✓（H08 ✓）。 */
    public static function normalizeMisfire(string $policy): string
    {
        $upper = strtoupper(trim($policy));
        if ($upper === Constants::MISFIRE_SKIP) {
            return Constants::MISFIRE_SKIP;
        }
        if ($upper === Constants::MISFIRE_FIRE_ALL) {
            return Constants::MISFIRE_FIRE_ALL;
        }

        return Constants::MISFIRE_FIRE_ONCE;
    }

    /** 归一 **并发策略** ✓（H09 ✓）。 */
    public static function normalizeConcurrency(string $policy): string
    {
        $upper = strtoupper(trim($policy));
        if ($upper === Constants::CONCURRENCY_DISALLOW) {
            return Constants::CONCURRENCY_DISALLOW;
        }
        if ($upper === Constants::CONCURRENCY_WAIT) {
            return Constants::CONCURRENCY_WAIT;
        }

        return Constants::CONCURRENCY_ALLOW;
    }

    /** 归一 **任务状态** ✓（H10 ✓）。 */
    public static function normalizeStatus(string $status): string
    {
        $upper = strtoupper(trim($status));
        if ($upper === Constants::STATUS_RUNNING) {
            return Constants::STATUS_RUNNING;
        }
        if ($upper === Constants::STATUS_PAUSED) {
            return Constants::STATUS_PAUSED;
        }
        if ($upper === Constants::STATUS_COMPLETED) {
            return Constants::STATUS_COMPLETED;
        }

        return Constants::STATUS_IDLE;
    }

    /** 归一 **重试次数** ✓（H14 ✓）。 */
    public static function normalizeRetries(int $retries): int
    {
        if ($retries < 0) {
            return 0;
        }

        return min($retries, Constants::MAX_RETRIES);
    }

    /** 归一 **任务超时** ✓（H15 ✓）。 */
    public static function normalizeTimeout(int $timeoutMs): int
    {
        if ($timeoutMs < 0) {
            return 0;
        }

        return min($timeoutMs, Constants::MAX_TIMEOUT_MS);
    }

    /** 归一 **分片数** ✓（H16 ✓）。 */
    public static function normalizeShardCount(int $count): int
    {
        if ($count <= 0) {
            return 1;
        }

        return min($count, Constants::MAX_SHARD_COUNT);
    }

    /** 校验 **分片下标** ✓（H16 ✓）。 */
    public static function validateShardIndex(int $index, int $count): string
    {
        $normalized = self::normalizeShardCount($count);
        if ($index < 0 || $index >= $normalized) {
            return Code::INVALID_SHARD;
        }

        return Code::OK;
    }

    /** 校验 **任务 ID** ✓（H06 ✓）。 */
    public static function validateTaskId(string $taskId): string
    {
        $trimmed = trim($taskId);
        if ($trimmed === '') {
            return Code::INVALID_TASK_ID;
        }
        if (strlen($trimmed) > Constants::MAX_TASK_ID_LENGTH) {
            return Code::TASK_ID_TOO_LONG;
        }

        return Code::OK;
    }

    /** 校验 **幂等键** ✓（H18 ✓ —— 空串**允许** ✓）。 */
    public static function validateIdempotentKey(string $key): string
    {
        if (strlen($key) > Constants::MAX_IDEMPOTENT_KEY_LENGTH) {
            return Code::IDEMPOTENT_KEY_TOO_LONG;
        }

        return Code::OK;
    }

    /** 判 **键是否敏感** ✓（H19 ✓）。 */
    public static function isSensitiveKey(string $key): bool
    {
        return in_array(strtolower(trim($key)), Constants::SENSITIVE_KEYS, true);
    }

    /**
     * 渲染 **键值对** ✓（H19 ✓ —— 按**名字典序** ✓）。
     *
     * @param array<string, string> $params 键值对 ✓
     */
    public static function renderParams(array $params): string
    {
        $sorted = $params;
        ksort($sorted, SORT_STRING);
        $parts = [];
        foreach ($sorted as $key => $value) {
            if (self::isSensitiveKey((string) $key)) {
                $value = '***';
            }
            $parts[] = $key . '=' . $value;
        }

        return implode(', ', $parts);
    }

    /**
     * 归一 **星期集合** ✓（H02 ✓ —— `7` → `0` ✓ —— 去重排序 ✓）。
     *
     * @param array<int, int> $values 星期集合 ✓
     * @return array<int, int> 归一后的集合 ✓
     */
    public static function normalizeWeekdays(array $values): array
    {
        $seen = [];
        foreach ($values as $value) {
            $normalized = $value === 7 ? 0 : $value;
            if ($normalized >= 0 && $normalized <= 6) {
                $seen[$normalized] = true;
            }
        }
        $out = [];
        for ($value = 0; $value <= 6; $value++) {
            if (isset($seen[$value])) {
                $out[] = $value;
            }
        }

        return $out;
    }

    /**
     * 解析 **cron 单段** ✓（H03 ✓）。
     *
     * @return array<int, int>|null 取值集合 ✓ —— 失败为 null ✓
     */
    public static function parseField(string $segment, int $min, int $max): ?array
    {
        if ($segment === '') {
            return null;
        }
        $seen = [];
        foreach (explode(',', $segment) as $part) {
            if ($part === '') {
                return null;
            }
            $values = self::parseRange($part, $min, $max);
            if ($values === null) {
                return null;
            }
            foreach ($values as $value) {
                $seen[$value] = true;
            }
        }
        $out = [];
        for ($value = $min; $value <= $max; $value++) {
            if (isset($seen[$value])) {
                $out[] = $value;
            }
        }

        return $out;
    }

    /**
     * 解析 **一个范围项** ✓（H03 ✓）。
     *
     * @return array<int, int>|null 取值集合 ✓ —— 失败为 null ✓
     */
    public static function parseRange(string $part, int $min, int $max): ?array
    {
        $step = 1;
        $expr = $part;
        $slash = strpos($part, '/');
        if ($slash !== false) {
            $expr = substr($part, 0, $slash);
            $parsed = self::parsePositiveInt(substr($part, $slash + 1));
            if ($parsed === null || $parsed <= 0) {
                return null;
            }
            $step = $parsed;
        }
        $start = $min;
        $end = $max;
        if ($expr !== '*') {
            $dash = strpos($expr, '-');
            if ($dash !== false) {
                $left = self::parsePositiveInt(substr($expr, 0, $dash));
                $right = self::parsePositiveInt(substr($expr, $dash + 1));
                if ($left === null || $right === null || $left > $right) {
                    return null;
                }
                $start = $left;
                $end = $right;
            } else {
                $single = self::parsePositiveInt($expr);
                if ($single === null) {
                    return null;
                }
                $start = $single;
                // **`a/n`** → **等同 `a-该段最大值`/n** ✓（H03 ✓）
                $end = $step === 1 ? $single : $max;
            }
        }
        if ($start < $min || $end > $max) {
            return null;
        }
        $out = [];
        for ($value = $start; $value <= $end; $value += $step) {
            $out[] = $value;
        }

        return $out;
    }

    /** 解析 **非负整数** ✓。 */
    public static function parsePositiveInt(string $raw): ?int
    {
        if ($raw === '' || !ctype_digit($raw)) {
            return null;
        }

        return (int) $raw;
    }
}
