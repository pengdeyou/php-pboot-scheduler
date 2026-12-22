<?php

declare(strict_types=1);

namespace PbootScheduler;

/**
 * **各类上限与策略集合** ✓（H06/H08~H16/H18 ✓）。
 */
final class Constants
{
    /** 任务 ID 长度上限 ✓。 */
    public const MAX_TASK_ID_LENGTH = 128;
    /** 幂等键长度上限 ✓。 */
    public const MAX_IDEMPOTENT_KEY_LENGTH = 128;
    /** 重试次数上限 ✓。 */
    public const MAX_RETRIES = 10;
    /** 任务超时上限 ✓。 */
    public const MAX_TIMEOUT_MS = 3600000;
    /** 分片数上限 ✓。 */
    public const MAX_SHARD_COUNT = 1024;
    /** cron 搜索年限 ✓。 */
    public const MAX_CRON_YEARS = 4;

    /** misfire 策略集合 ✓（H08 ✓）。 */
    public const MISFIRE_POLICIES = ['FIRE_ONCE', 'SKIP', 'FIRE_ALL'];
    /** 并发策略集合 ✓（H09 ✓）。 */
    public const CONCURRENCY_POLICIES = ['ALLOW', 'DISALLOW', 'WAIT'];
    /** 任务状态集合 ✓（H10 ✓）。 */
    public const TASK_STATUSES = ['IDLE', 'RUNNING', 'PAUSED', 'COMPLETED'];
    /** 敏感键集合 ✓（H19 ✓）。 */
    public const SENSITIVE_KEYS = ['password', 'secret', 'token', 'apikey', 'api_key'];

    /** 立即执行一次 ✓。 */
    public const MISFIRE_FIRE_ONCE = 'FIRE_ONCE';
    /** 跳过 ✓。 */
    public const MISFIRE_SKIP = 'SKIP';
    /** 补跑全部 ✓。 */
    public const MISFIRE_FIRE_ALL = 'FIRE_ALL';
    /** 允许并发 ✓。 */
    public const CONCURRENCY_ALLOW = 'ALLOW';
    /** 禁止并发 ✓。 */
    public const CONCURRENCY_DISALLOW = 'DISALLOW';
    /** 等待上次结束 ✓。 */
    public const CONCURRENCY_WAIT = 'WAIT';
    /** 空闲 ✓。 */
    public const STATUS_IDLE = 'IDLE';
    /** 执行中 ✓。 */
    public const STATUS_RUNNING = 'RUNNING';
    /** 已暂停 ✓。 */
    public const STATUS_PAUSED = 'PAUSED';
    /** 已完成 ✓。 */
    public const STATUS_COMPLETED = 'COMPLETED';

    private function __construct()
    {
    }
}
