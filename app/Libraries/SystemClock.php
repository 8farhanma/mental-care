<?php

namespace App\Libraries;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * PSR-20 clock backed by the system time.
 *
 * OTPHP (used for admin two-factor authentication) requires a clock
 * implementation since 11.3 and will make it mandatory in 12.0.
 */
final class SystemClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
