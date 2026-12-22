<?php

declare(strict_types=1);

namespace PbootScheduler;

/**
 * **执行结果** ✓（H13/H17 ✓）。
 */
final class Execution
{
    /** @var string */
    public string $error = '';
    /** @var int */
    public int $durationMs = 0;
    /** @var int */
    public int $firedAt = 0;
}
