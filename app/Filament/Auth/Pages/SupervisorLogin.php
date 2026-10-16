<?php

namespace App\Filament\Auth\Pages;

use App\Support\LoginAttemptLimiter;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class SupervisorLogin extends Login
{
    protected function rateLimit($maxAttempts, $decaySeconds = 60, $method = null, $component = null): void {}

    public function authenticate(): ?LoginResponse
    {
        $limiter = app(LoginAttemptLimiter::class);
        $ip = request()->ip();
        $remainingSeconds = $limiter->secondsUntilAllowed($ip);

        if ($remainingSeconds > 0) {
            Notification::make()
                ->danger()
                ->title('Login temporarily blocked')
                ->body("Try again in {$remainingSeconds} seconds.")
                ->send();

            return null;
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            if (filled(data_get($this->data, 'email')) && filled(data_get($this->data, 'password'))) {
                $limiter->recordFailure($ip);
            }

            throw $exception;
        }

        if (Filament::auth()->check()) {
            $limiter->clear($ip);
        }

        return $response;
    }
}
