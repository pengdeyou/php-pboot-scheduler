<?php

declare(strict_types=1);

namespace PbootScheduler;

/**
 * **统一结果码** ✓（H20 ✓ —— 字符串值跨语言完全一致 ✓）。
 */
final class Code
{
    /** 成功 ✓。 */
    public const OK = 'OK';
    /** cron 表达式非法 ✓。 */
    public const INVALID_CRON = 'INVALID_CRON';
    /** 四年内无触发点 ✓。 */
    public const NO_NEXT_FIRE = 'NO_NEXT_FIRE';
    /** 任务 ID 非法 ✓。 */
    public const INVALID_TASK_ID = 'INVALID_TASK_ID';
    /** 任务 ID 超长 ✓。 */
    public const TASK_ID_TOO_LONG = 'TASK_ID_TOO_LONG';
    /** 任务不存在 ✓。 */
    public const TASK_NOT_FOUND = 'TASK_NOT_FOUND';
    /** 分片下标越界 ✓。 */
    public const INVALID_SHARD = 'INVALID_SHARD';
    /** 幂等键超长 ✓。 */
    public const IDEMPOTENT_KEY_TOO_LONG = 'IDEMPOTENT_KEY_TOO_LONG';
    /** 内部错误 ✓。 */
    public const INTERNAL = 'INTERNAL';

    private function __construct()
    {
    }
}
