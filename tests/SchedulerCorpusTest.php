<?php

declare(strict_types=1);

namespace PbootScheduler\Tests;

use PHPUnit\Framework\TestCase;
use PbootScheduler\Code;
use PbootScheduler\Constants;
use PbootScheduler\Cron;
use PbootScheduler\Registry;
use PbootScheduler\Rules;
use PbootScheduler\Task;

/**
 * **SCHEDULER 语料对照** ✓（H01~H20 ✓）。
 */
final class SchedulerCorpusTest extends TestCase
{
    /** 读语料 ✓。 */
    private function corpus(): array
    {
        $raw = file_get_contents(__DIR__ . '/../testdata/scheduler_corpus.json');
        self::assertIsString($raw, '读不到语料');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /** 取段落 ✓。 */
    private function items(string $section): array
    {
        return $this->corpus()[$section] ?? [];
    }

    /** 核对 **cron 解析** ✓（H01~H03 ✓）。 */
    public function testCronParse(): void
    {
        foreach ($this->items('cron_parse_cases') as $item) {
            [, $code] = Cron::parse((string) $item['cron']);
            self::assertSame((string) $item['expect_code'], $code, $item['id'] . ' 码');
        }
    }

    /** 核对 **cron 单段展开** ✓（H03 ✓）。 */
    public function testCronField(): void
    {
        foreach ($this->items('cron_field_cases') as $item) {
            $id = (string) $item['id'];
            [$values, $code] = Cron::parseFieldValue((string) $item['field'], (string) $item['expr']);
            self::assertSame(Code::OK, $code, $id . ' 码');
            self::assertIsArray($values, $id . ' 取值');
            if (isset($item['expect_values'])) {
                self::assertSame($item['expect_values'], array_values($values), $id . ' 取值');
            }
            if (isset($item['expect_count'])) {
                self::assertSame((int) $item['expect_count'], count($values), $id . ' 数量');
            }
        }
    }

    /** 核对 **cron 下一次触发** ✓（H04 ✓）。 */
    public function testCronNext(): void
    {
        foreach ($this->items('cron_next_cases') as $item) {
            $id = (string) $item['id'];
            [$cron, $code] = Cron::parse((string) $item['cron']);
            self::assertSame(Code::OK, $code, $id . ' 解析');
            self::assertNotNull($cron, $id . ' cron');
            $next = $cron->next((int) $item['now']);
            if (!empty($item['expect_no_fire'])) {
                self::assertSame(0, $next, $id . ' 应无触发点');
                continue;
            }
            self::assertSame((int) $item['expect_next'], $next, $id . ' 下次触发');
        }
    }

    /** 核对 **cron 命中判定** ✓（H05 ✓）。 */
    public function testCronMatch(): void
    {
        foreach ($this->items('cron_match_cases') as $item) {
            $id = (string) $item['id'];
            [$cron, $code] = Cron::parse((string) $item['cron']);
            self::assertSame(Code::OK, $code, $id . ' 解析');
            self::assertNotNull($cron, $id . ' cron');
            self::assertSame((bool) $item['expect_match'], $cron->matches((int) $item['now']), $id . ' 命中');
        }
    }

    /** 核对**任务注册与生命周期** ✓（H06/H07/H10~H13 ✓）。 */
    public function testTask(): void
    {
        foreach ($this->items('task_cases') as $item) {
            $id = (string) $item['id'];
            $registry = new Registry();
            $taskId = (string) $item['task_id'];
            switch ((string) $item['action']) {
                case 'register':
                    $task = new Task();
                    $task->taskId = $taskId;
                    $task->cron = '0 * * * *';
                    self::assertSame((string) $item['expect_code'], $registry->register($task), $id . ' 注册码');
                    break;
                case 'register_twice':
                    $first = new Task();
                    $first->taskId = $taskId;
                    $first->cron = '0 * * * *';
                    $first->misfire = 'skip';
                    $registry->register($first);
                    $second = new Task();
                    $second->taskId = $taskId;
                    $second->cron = '*/5 * * * *';
                    $second->misfire = 'fire_all';
                    self::assertSame((string) $item['expect_code'], $registry->register($second), $id . ' 重复注册码');
                    $stored = $registry->get($taskId);
                    self::assertNotNull($stored, $id . ' 任务应存在');
                    self::assertSame('*/5 * * * *', $stored->cron, $id . ' 应覆盖旧定义');
                    self::assertSame(Constants::MISFIRE_FIRE_ALL, $stored->misfire, $id . ' 应覆盖策略');
                    break;
                case 'pause':
                    self::assertSame((string) $item['expect_code'], $registry->pause($taskId), $id . ' 暂停码');
                    break;
                case 'resume':
                    self::assertSame((string) $item['expect_code'], $registry->resume($taskId), $id . ' 恢复码');
                    break;
                case 'pause_resume':
                    $task = new Task();
                    $task->taskId = $taskId;
                    $task->cron = '0 * * * *';
                    $registry->register($task);
                    $registry->pause($taskId);
                    $registry->resume($taskId);
                    $stored = $registry->get($taskId);
                    self::assertNotNull($stored, $id . ' 任务应存在');
                    self::assertSame((string) $item['expect_status'], $stored->status, $id . ' 恢复后状态');
                    break;
                case 'pause_only':
                    $task = new Task();
                    $task->taskId = $taskId;
                    $task->cron = '0 * * * *';
                    $registry->register($task);
                    self::assertSame((string) $item['expect_code'], $registry->pause($taskId), $id . ' 暂停码');
                    $stored = $registry->get($taskId);
                    self::assertNotNull($stored, $id . ' 任务应存在');
                    self::assertSame((string) $item['expect_status'], $stored->status, $id . ' 暂停后状态');
                    break;
                case 'manual':
                    $task = new Task();
                    $task->taskId = $taskId;
                    $task->cron = '0 * * * *';
                    $registry->register($task);
                    $execution = $registry->trigger($taskId, static function (): void {
                    });
                    self::assertNotNull($execution, $id . ' 应返回执行结果');
                    self::assertSame('', $execution->error, $id . ' 不应有错误');
                    break;
                case 'manual_paused':
                    $task = new Task();
                    $task->taskId = $taskId;
                    $task->cron = '0 * * * *';
                    $registry->register($task);
                    $registry->pause($taskId);
                    self::assertNotNull($registry->trigger($taskId, static function (): void {
                    }), $id . ' 暂停中仍应执行');
                    break;
            }
        }
    }

    /** 核对**策略归一** ✓（H08/H09/H10 ✓）。 */
    public function testPolicy(): void
    {
        foreach ($this->items('policy_cases') as $item) {
            $id = (string) $item['id'];
            $kind = (string) $item['kind'];
            $got = match ($kind) {
                'misfire' => Rules::normalizeMisfire((string) $item['value']),
                'concurrency' => Rules::normalizeConcurrency((string) $item['value']),
                default => Rules::normalizeStatus((string) $item['value']),
            };
            self::assertSame((string) $item['expect'], $got, $id . ' 策略');
        }
    }

    /** 核对**分片** ✓（H16 ✓）。 */
    public function testShard(): void
    {
        foreach ($this->items('shard_cases') as $item) {
            $id = (string) $item['id'];
            if ((string) $item['action'] === 'count') {
                self::assertSame(
                    (int) $item['expect_count'],
                    Rules::normalizeShardCount((int) $item['shard_count']),
                    $id . ' 分片数'
                );
                continue;
            }
            self::assertSame(
                (string) $item['expect_code'],
                Rules::validateShardIndex((int) $item['shard_index'], (int) $item['shard_count']),
                $id . ' 分片下标码'
            );
        }
    }

    /** 核对**重试与超时** ✓（H14/H15 ✓）。 */
    public function testRetryTimeout(): void
    {
        foreach ($this->items('retry_cases') as $item) {
            self::assertSame(
                (int) $item['expect_retries'],
                Rules::normalizeRetries((int) $item['retries']),
                $item['id'] . ' 重试'
            );
        }
        foreach ($this->items('timeout_cases') as $item) {
            self::assertSame(
                (int) $item['expect_timeout'],
                Rules::normalizeTimeout((int) $item['timeout']),
                $item['id'] . ' 超时'
            );
        }
    }

    /** 核对**幂等键** ✓（H18 ✓）。 */
    public function testIdempotent(): void
    {
        foreach ($this->items('idempotent_cases') as $item) {
            self::assertSame(
                (string) $item['expect_code'],
                Rules::validateIdempotentKey((string) $item['key']),
                $item['id'] . ' 幂等键码'
            );
        }
    }

    /** 核对**敏感信息脱敏** ✓（H19 ✓）。 */
    public function testRender(): void
    {
        foreach ($this->items('render_cases') as $item) {
            $params = [];
            foreach ($item['params'] ?? [] as $key => $value) {
                $params[(string) $key] = (string) $value;
            }
            self::assertSame(
                (string) $item['expect_render'],
                Rules::renderParams($params),
                $item['id'] . ' 渲染'
            );
        }
    }

    /** 核对**执行异常隔离** ✓（H13 ✓）。 */
    public function testExecute(): void
    {
        foreach ($this->items('execute_cases') as $item) {
            $id = (string) $item['id'];
            $registry = new Registry();
            $task = new Task();
            $task->taskId = 't1';
            $task->cron = '0 * * * *';
            $registry->register($task);
            $body = static function (): void {
            };
            if (!empty($item['expect_error'])) {
                $body = static function (): void {
                    throw new \RuntimeException('boom');
                };
            }
            $execution = $registry->trigger('t1', $body);
            self::assertNotNull($execution, $id . ' 应返回执行结果');
            self::assertSame((bool) $item['expect_error'], $execution->error !== '', $id . ' 错误标记');
            self::assertGreaterThanOrEqual(0, $execution->durationMs, $id . ' 耗时应非负');
        }
    }

    /** 核对**执行历史** ✓（H17 ✓）。 */
    public function testHistory(): void
    {
        foreach ($this->items('history_cases') as $item) {
            $id = (string) $item['id'];
            $registry = new Registry();
            $task = new Task();
            $task->taskId = 't1';
            $task->cron = '0 * * * *';
            $registry->register($task);
            if ((string) $item['action'] === 'after_run') {
                $registry->trigger('t1', static function (): void {
                });
                $stored = $registry->get('t1');
                self::assertNotNull($stored, $id . ' 任务应存在');
                if (!empty($item['expect_has_last'])) {
                    self::assertNotSame(0, $stored->lastFire, $id . ' 应有上次执行时刻');
                }
                if (!empty($item['expect_has_next'])) {
                    self::assertNotSame(0, $registry->nextFireOf('t1', 1773576000), $id . ' 应有下次执行时刻');
                }
                if (!empty($item['expect_duration_non_negative'])) {
                    self::assertGreaterThanOrEqual(0, $stored->durationMs, $id . ' 耗时应非负');
                }
                continue;
            }
            $stored = $registry->get('t1');
            self::assertNotNull($stored, $id . ' 任务应存在');
            if (empty($item['expect_has_last'])) {
                self::assertSame(0, $stored->lastFire, $id . ' 未执行过不应有上次执行时刻');
            }
        }
    }

    /** 核对**默认值与常量** ✓（H01/H06/H08~H20 ✓）。 */
    public function testDefaults(): void
    {
        $node = $this->corpus()['defaults_case'];
        self::assertSame((int) $node['max_task_id_length'], Constants::MAX_TASK_ID_LENGTH, '任务 ID 上限');
        self::assertSame((int) $node['max_idempotent_key_length'], Constants::MAX_IDEMPOTENT_KEY_LENGTH, '幂等键上限');
        self::assertSame((int) $node['max_retries'], Constants::MAX_RETRIES, '重试上限');
        self::assertSame((int) $node['max_timeout_ms'], Constants::MAX_TIMEOUT_MS, '超时上限');
        self::assertSame((int) $node['max_shard_count'], Constants::MAX_SHARD_COUNT, '分片上限');
        self::assertSame((int) $node['max_cron_years'], Constants::MAX_CRON_YEARS, 'cron 搜索年限');
        self::assertSame(count($node['misfire_policies']), count(Constants::MISFIRE_POLICIES), 'misfire 集合');
        self::assertSame(count($node['concurrency_policies']), count(Constants::CONCURRENCY_POLICIES), '并发集合');
        self::assertSame(count($node['task_statuses']), count(Constants::TASK_STATUSES), '状态集合');
        foreach ($node['sensitive_keys'] as $key) {
            self::assertTrue(Rules::isSensitiveKey((string) $key), '应判为敏感');
        }
        $codes = [
            Code::OK,
            Code::INVALID_CRON,
            Code::NO_NEXT_FIRE,
            Code::INVALID_TASK_ID,
            Code::TASK_ID_TOO_LONG,
            Code::TASK_NOT_FOUND,
            Code::INVALID_SHARD,
            Code::IDEMPOTENT_KEY_TOO_LONG,
            Code::INTERNAL,
        ];
        foreach ($node['expect_codes'] as $code) {
            self::assertContains((string) $code, $codes, '缺错误码');
        }
    }
}
