<?php

declare(strict_types=1);

namespace PbootScheduler;

/**
 * **任务定义** ✓（H06 ✓）。
 */
final class Task
{
    /** @var string */
    public string $taskId = '';
    /** @var string */
    public string $cron = '';
    /** @var string */
    public string $misfire = Constants::MISFIRE_FIRE_ONCE;
    /** @var string */
    public string $concurrency = Constants::CONCURRENCY_ALLOW;
    /** @var int */
    public int $retries = 0;
    /** @var int */
    public int $timeoutMs = 0;
    /** @var int */
    public int $shardCount = 1;
    /** @var int */
    public int $shardIndex = 0;
    /** @var string */
    public string $idempotentKey = '';
    /** @var array<string, string> */
    public array $params = [];
    /** @var string */
    public string $status = Constants::STATUS_IDLE;
    /** @var int */
    public int $lastFire = 0;
    /** @var int */
    public int $nextFire = 0;
    /** @var int */
    public int $durationMs = 0;
}
