<?php

declare(strict_types=1);

namespace PbootScheduler;

use Throwable;

/**
 * **任务注册表** ✓（H06/H07/H10~H13 ✓）。
 */
final class Registry
{
    /** @var array<string, Task> */
    private array $tasks = [];

    /**
     * 注册任务 ✓（H06/H07 ✓ —— 重复注册**覆盖** ✓ —— 不报错 ✓）。
     */
    public function register(Task $task): string
    {
        $task->taskId = trim($task->taskId);
        $idCode = Rules::validateTaskId($task->taskId);
        if ($idCode !== Code::OK) {
            return $idCode;
        }
        $keyCode = Rules::validateIdempotentKey($task->idempotentKey);
        if ($keyCode !== Code::OK) {
            return $keyCode;
        }
        [, $cronCode] = Cron::parse($task->cron);
        if ($cronCode !== Code::OK) {
            return $cronCode;
        }
        $task->misfire = Rules::normalizeMisfire($task->misfire);
        $task->concurrency = Rules::normalizeConcurrency($task->concurrency);
        $task->retries = Rules::normalizeRetries($task->retries);
        $task->timeoutMs = Rules::normalizeTimeout($task->timeoutMs);
        $task->shardCount = Rules::normalizeShardCount($task->shardCount);
        $shardCode = Rules::validateShardIndex($task->shardIndex, $task->shardCount);
        if ($shardCode !== Code::OK) {
            return $shardCode;
        }
        $task->status = Rules::normalizeStatus($task->status);
        $this->tasks[$task->taskId] = $task;

        return Code::OK;
    }

    /** 取任务 ✓ —— 不存在为 null ✓。 */
    public function get(string $taskId): ?Task
    {
        return $this->tasks[trim($taskId)] ?? null;
    }

    /** 暂停任务 ✓（H12 ✓ —— 重复暂停**幂等** ✓）。 */
    public function pause(string $taskId): string
    {
        $task = $this->get($taskId);
        if ($task === null) {
            return Code::TASK_NOT_FOUND;
        }
        $task->status = Constants::STATUS_PAUSED;

        return Code::OK;
    }

    /** 恢复任务 ✓（H12 ✓）。 */
    public function resume(string $taskId): string
    {
        $task = $this->get($taskId);
        if ($task === null) {
            return Code::TASK_NOT_FOUND;
        }
        $task->status = Constants::STATUS_IDLE;

        return Code::OK;
    }

    /**
     * 手动触发任务 ✓（H11 ✓ —— 暂停中**仍执行** ✓ —— 异常**不冒泡** ✓）。
     */
    public function trigger(string $taskId, ?callable $body = null): ?Execution
    {
        $task = $this->get($taskId);
        if ($task === null) {
            return null;
        }
        $started = microtime(true);
        $execution = new Execution();
        $execution->firedAt = (int) $started;
        if ($body !== null) {
            try {
                $body();
            } catch (Throwable $exception) {
                // **异常隔离** ✓ —— 记入结果 ✓ —— **不冒泡** ✓
                $execution->error = $exception->getMessage();
            }
        }
        $execution->durationMs = (int) round((microtime(true) - $started) * 1000);
        $task->lastFire = $execution->firedAt;
        $task->durationMs = $execution->durationMs;

        return $execution;
    }

    /** 取 **下次触发时刻** ✓（H04/H10 ✓ —— 暂停中返回 0 ✓）。 */
    public function nextFireOf(string $taskId, int $nowEpochSecond): int
    {
        $task = $this->get($taskId);
        if ($task === null) {
            return 0;
        }
        if ($task->status === Constants::STATUS_PAUSED) {
            return 0;
        }
        [$cron, $code] = Cron::parse($task->cron);
        if ($code !== Code::OK || $cron === null) {
            return 0;
        }

        return $cron->next($nowEpochSecond);
    }
}
