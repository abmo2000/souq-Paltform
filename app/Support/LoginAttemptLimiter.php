<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class LoginAttemptLimiter
{
    public function secondsUntilAllowed(string $ip): int
    {
        $lockKey = $this->key('lock', $ip);
        $lockedUntil = Cache::get($lockKey);

        if (! is_int($lockedUntil) || $lockedUntil <= now()->timestamp) {
            Cache::forget($lockKey);

            return 0;
        }

        return $lockedUntil - now()->timestamp;
    }

    public function recordFailure(string $ip): int
    {
        $windowSeconds = (int) config('souq.auth.login_failure_window_seconds', 86400);
        $failureKey = $this->key('failures', $ip);

        Cache::add($failureKey, 0, now()->addSeconds($windowSeconds));
        $failures = (int) Cache::increment($failureKey);
        $delay = $this->delayForFailures($failures);

        if ($delay > 0) {
            Cache::put(
                $this->key('lock', $ip),
                now()->addSeconds($delay)->timestamp,
                now()->addSeconds($delay),
            );
        }

        return $delay;
    }

    public function clear(string $ip): void
    {
        Cache::forget($this->key('failures', $ip));
        Cache::forget($this->key('lock', $ip));
    }

    private function delayForFailures(int $failures): int
    {
        $stages = (array) config('souq.auth.login_failure_stages', []);
        ksort($stages);
        $delay = 0;

        foreach ($stages as $threshold => $seconds) {
            if ($failures < (int) $threshold) {
                break;
            }

            $delay = (int) $seconds;
        }

        $maximumThreshold = $stages === []
            ? 0
            : (int) max(array_map('intval', array_keys($stages)));

        if ($failures > $maximumThreshold) {
            return (int) config('souq.auth.login_ip_block_seconds', 86400);
        }

        return $delay;
    }

    private function key(string $type, string $ip): string
    {
        return 'login-attempt:'.$type.':'.hash('sha256', $ip);
    }
}
